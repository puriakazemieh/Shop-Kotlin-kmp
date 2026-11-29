<?php
namespace Carmilla\Core\Entitlement;

use Carmilla\Core\Builder\BuilderPairingService;
use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\SkuUpgradeAndUpdaterService', false ) ) {

/**
 * SKU-Aware Package Upgrade, Lifecycle Transition & Co-Install Kernel Compatibility Service.
 *
 * Connects package updates and license entitlement to SKU, site binding, and version:
 * - Rejects wrong-product packages and foreign-site licenses.
 * - Prevents maintenance updates from sneaking in unpurchased modules or builder targets.
 * - Preserves site identity (siteId) and all site data across Base->Vertical upgrades,
 *   downgrades, grace periods, renewals, revocations, and transfers (zero purge).
 * - Validates co-install kernel major-version compatibility.
 *
 * Part of Task P04-ENTITLEMENT-CODE-044.
 */
class SkuUpgradeAndUpdaterService {

	public const OPT_UPGRADE_HISTORY = 'carmilla_sku_upgrade_history';

	/**
	 * Applies a SKU package + entitlement upgrade/update safely without data loss.
	 *
	 * @param array<string, mixed> $package_manifest
	 * @param array<string, mixed> $claims
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function apply_package_upgrade( array $package_manifest, array $claims ) {
		$target_host  = strtolower( trim( (string) ( $package_manifest['host'] ?? '' ) ) );
		$expected_host = self::resolve_expected_host( $package_manifest );
		if ( '' === $target_host || $target_host !== $expected_host ) {
			return new \WP_Error(
				'WRONG_PRODUCT_PACKAGE',
				'بسته ارتقا با نوع محصول فعلی (پوسته یا افزونه) مطابقت ندارد.',
				[ 'status' => 400 ]
			);
		}

		// Site binding & license validation (allows active or grace_period)
		$claim_site = (string) ( $claims['site_url'] ?? $claims['site_binding'] ?? '' );
		if ( '' !== $claim_site && function_exists( 'get_site_url' ) ) {
			$norm_claim = untrailingslashit( strtolower( trim( $claim_site ) ) );
			$norm_site  = untrailingslashit( strtolower( trim( get_site_url() ) ) );
			if ( $norm_claim !== $norm_site ) {
				return new \WP_Error(
					'SITE_BINDING_MISMATCH',
					'این مجوز به دامنه دیگری متصل است و روی این سایت قابل اعمال نیست.',
					[ 'status' => 403 ]
				);
			}
		}

		if ( ! EntitlementResolver::validate_license( $claims, true ) ) {
			return new \WP_Error(
				'INVALID_LICENSE_CLAIMS',
				'مجوز خرید معتبر نیست یا منقضی/لغو شده است.',
				[ 'status' => 403 ]
			);
		}

		$update_type       = strtolower( trim( (string) ( $package_manifest['updateType'] ?? 'upgrade' ) ) );
		$pkg_features      = isset( $package_manifest['features'] ) && is_array( $package_manifest['features'] ) ? $package_manifest['features'] : [];
		$pkg_builders      = isset( $package_manifest['builders'] ) && is_array( $package_manifest['builders'] ) ? $package_manifest['builders'] : [];
		$entitled_skus     = isset( $claims['skus'] ) && is_array( $claims['skus'] ) ? $claims['skus'] : [];
		$entitled_builders = isset( $claims['builders'] ) && is_array( $claims['builders'] ) ? $claims['builders'] : [];

		// Regular maintenance updates must not inject unpurchased verticals or new builder targets
		if ( 'maintenance' === $update_type ) {
			$sku_feature_map = [
				'commerce.core'  => 'sku_commerce',
				'academy.core'   => 'sku_academy',
				'clinic.booking' => 'sku_clinic_booking',
				'psych.tests'    => 'sku_psych',
			];
			foreach ( $sku_feature_map as $feat => $req_sku ) {
				if ( in_array( $feat, $pkg_features, true ) && ! in_array( $req_sku, $entitled_skus, true ) ) {
					return new \WP_Error(
						'UNENTITLED_MODULE_IN_UPDATE',
						'به‌روزرسانی معمولی نمی‌تواند ماژول خریداری‌نشده را وارد بسته کند.',
						[ 'status' => 403 ]
					);
				}
			}
			foreach ( $pkg_builders as $b_target => $b_enabled ) {
				if ( $b_enabled && empty( $entitled_builders[ $b_target ] ) && ! in_array( 'sku_builder_' . $b_target, $entitled_skus, true ) ) {
					return new \WP_Error(
						'UNENTITLED_BUILDER_IN_UPDATE',
						'به‌روزرسانی معمولی نمی‌تواند هدف اپ‌ساز خریداری‌نشده اضافه کند.',
						[ 'status' => 403 ]
					);
				}
			}
		}

		// Preserve siteId & existing data across upgrade
		$site_id = class_exists( BuilderPairingService::class )
			? (string) BuilderPairingService::get_site_identity()['siteId']
			: (string) get_option( 'carmilla_builder_site_id', '' );

		update_option( 'carmilla_license_claims', $claims, false );

		$history   = get_option( self::OPT_UPGRADE_HISTORY, [] );
		$history   = is_array( $history ) ? $history : [];
		$record    = [
			'host'         => $target_host,
			'version'      => sanitize_text_field( (string) ( $package_manifest['version'] ?? '1.0.0' ) ),
			'skus'         => array_values( $entitled_skus ),
			'features'     => array_values( $pkg_features ),
			'siteId'       => $site_id,
			'dataPurged'   => false,
			'appliedAt'    => time(),
		];
		$history[] = $record;
		update_option( self::OPT_UPGRADE_HISTORY, array_slice( $history, -25 ), false );

		return $record;
	}

	/**
	 * Executes lifecycle transitions (grace, renew, downgrade, revoke, transfer) without purging site data.
	 *
	 * @param array<string, mixed> $claims
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function transition_lifecycle( string $action, array $claims ) {
		$action = strtolower( trim( $action ) );
		switch ( $action ) {
			case 'grace':
				$claims['status'] = 'grace_period';
				update_option( 'carmilla_license_claims', $claims, false );
				return [ 'status' => 'grace_period', 'dataPurged' => false, 'readAllowed' => true ];

			case 'renew':
				$claims['status']     = 'active';
				$claims['expires_at'] = time() + ( 365 * 86400 );
				update_option( 'carmilla_license_claims', $claims, false );
				return [ 'status' => 'active', 'dataPurged' => false, 'expiresAt' => $claims['expires_at'] ];

			case 'downgrade':
				$claims['status'] = 'active';
				$claims['skus']   = array_values( array_filter(
					(array) ( $claims['skus'] ?? [] ),
					static fn( $s ) => in_array( $s, [ 'sku_theme_base', 'sku_plugin_base' ], true )
				) );
				update_option( 'carmilla_license_claims', $claims, false );
				return [ 'status' => 'downgraded', 'skus' => $claims['skus'], 'dataPurged' => false ];

			case 'revoke':
				$claims['status'] = 'revoked';
				update_option( 'carmilla_license_claims', $claims, false );
				return [ 'status' => 'revoked', 'dataPurged' => false ];

			case 'transfer':
				$claims['status'] = 'transferred';
				update_option( 'carmilla_license_claims', $claims, false );
				return [ 'status' => 'transferred', 'dataPurged' => false ];

			default:
				return new \WP_Error( 'INVALID_LIFECYCLE_ACTION', 'عملیات چرخه حیات مجاز نیست.', [ 'status' => 400 ] );
		}
	}

	/**
	 * Verifies co-install kernel compatibility (major version must match; single kernel active).
	 *
	 * @return array{compatible: bool, code: string, themeMajor: int, pluginMajor: int}
	 */
	public static function check_coinstall_compatibility( string $theme_kernel_version, string $plugin_kernel_version ): array {
		$t_major = (int) explode( '.', $theme_kernel_version )[0];
		$p_major = (int) explode( '.', $plugin_kernel_version )[0];

		if ( $t_major !== $p_major ) {
			return [
				'compatible'  => false,
				'code'        => 'KERNEL_VERSION_MISMATCH',
				'themeMajor'  => $t_major,
				'pluginMajor' => $p_major,
			];
		}

		return [
			'compatible'  => true,
			'code'        => 'COMPATIBLE',
			'themeMajor'  => $t_major,
			'pluginMajor' => $p_major,
		];
	}

	/**
	 * @param array<string, mixed> $package_manifest
	 */
	private static function resolve_expected_host( array $package_manifest ): string {
		if ( ! empty( $package_manifest['expectedHost'] ) ) {
			return strtolower( trim( (string) $package_manifest['expectedHost'] ) );
		}
		if ( class_exists( RestInfrastructure::class ) ) {
			$mode = RestInfrastructure::get_provider_mode();
			if ( 'plugin' === $mode ) {
				return 'plugin';
			}
			if ( 'theme' === $mode ) {
				return 'theme';
			}
		}
		return 'theme';
	}
}

}
