<?php
namespace Carmilla\Core\Entitlement;

use Carmilla\Core\Catalog\CapabilityResolver;
use Carmilla\Core\Catalog\EntitlementSchema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\FeatureLifecycleService', false ) ) {

/**
 * Two-Gate Feature Lifecycle Service (Artifact Ceiling + Admin Toggle).
 *
 * Gate 1 (Immutable Build-Time Ceiling): Determined by `packaging-ceiling.json`
 * inside the installed artifact (if present) and physical module presence.
 * Gate 2 (Runtime Admin Toggle): Managed by the host admin via FeatureToggleService
 * without ever bypassing ceiling, entitlement, or release gates, and without
 * deleting existing site data when toggled off.
 *
 * Enforces uniform allow/deny across UI, routes, REST APIs, writes, and jobs
 * in Theme-only, Plugin-only, and Co-install modes.
 *
 * Part of Task P04-FEATURE-CODE-050.
 */
class FeatureLifecycleService {

	public const CEILING_FILE = 'packaging-ceiling.json';

	/**
	 * Reads the immutable build-time ceiling manifest if present in the active compatible artifact(s).
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_packaging_ceiling( ?string $ceiling_path = null ): ?array {
		if ( null !== $ceiling_path ) {
			return self::read_ceiling_file( $ceiling_path );
		}

		$candidate_dirs = [];
		if ( class_exists( '\Carmilla_Kernel' ) && \Carmilla_Kernel::is_booted() && method_exists( '\Carmilla_Kernel', 'get_host_core_dirs' ) ) {
			$candidate_dirs = array_values( \Carmilla_Kernel::get_host_core_dirs() );
		}
		if ( empty( $candidate_dirs ) ) {
			$candidate_dirs[] = dirname( __DIR__, 2 );
		}

		$ceilings = [];
		foreach ( array_unique( $candidate_dirs ) as $dir ) {
			$decoded = self::read_ceiling_file( rtrim( (string) $dir, '/\\' ) . '/' . self::CEILING_FILE );
			if ( is_array( $decoded ) ) {
				$ceilings[] = $decoded;
			}
		}

		if ( empty( $ceilings ) ) {
			return null;
		}
		if ( 1 === count( $ceilings ) ) {
			return $ceilings[0];
		}

		$merged_features = [];
		$merged_builders = [];
		foreach ( $ceilings as $c ) {
			if ( isset( $c['features'] ) && is_array( $c['features'] ) ) {
				foreach ( $c['features'] as $f ) {
					$merged_features[ (string) $f ] = true;
				}
			}
			if ( isset( $c['builders'] ) && is_array( $c['builders'] ) ) {
				foreach ( $c['builders'] as $target => $enabled ) {
					$merged_builders[ (string) $target ] = ! empty( $merged_builders[ (string) $target ] ) || ! empty( $enabled );
				}
			}
		}

		$features_list = array_keys( $merged_features );
		sort( $features_list );

		return [
			'contractVersion' => 1,
			'host'            => 'co-install',
			'features'        => $features_list,
			'builders'        => $merged_builders,
		];
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function read_ceiling_file( string $path ): ?array {
		if ( ! file_exists( $path ) ) {
			return null;
		}
		$raw = file_get_contents( $path );
		if ( false === $raw ) {
			return null;
		}
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : null;
	}

	/**
	 * Checks Gate 1: whether the feature is included in the artifact's immutable ceiling.
	 */
	public static function is_in_artifact_ceiling( string $feature_id, ?string $ceiling_path = null ): bool {
		$ceiling = self::get_packaging_ceiling( $ceiling_path );
		if ( is_array( $ceiling ) && isset( $ceiling['features'] ) && is_array( $ceiling['features'] ) ) {
			return in_array( $feature_id, $ceiling['features'], true );
		}
		return true;
	}

	/**
	 * Evaluates Gate 1 (ceiling + entitlement + release gate) AND Gate 2 (admin toggle).
	 *
	 * @param array<string, mixed> $overrides Optional test overrides ('ceilingPath', 'matrixArgs').
	 * @return array{allowed: bool, code: string, message: string, ceiling: bool, entitled: bool, releaseReady: bool, adminEnabled: bool}
	 */
	public static function evaluate_gate( string $feature_id, array $overrides = [] ): array {
		$ceiling_path = isset( $overrides['ceilingPath'] ) ? (string) $overrides['ceilingPath'] : null;
		$in_ceiling   = self::is_in_artifact_ceiling( $feature_id, $ceiling_path );

		if ( ! $in_ceiling ) {
			return [
				'allowed'      => false,
				'code'         => 'FEATURE_NOT_IN_ARTIFACT',
				'message'      => 'این قابلیت در بسته نصب‌شده وجود ندارد و نمی‌تواند فعال شود.',
				'ceiling'      => false,
				'entitled'     => false,
				'releaseReady' => false,
				'adminEnabled' => false,
			];
		}

		$matrix_args = isset( $overrides['matrixArgs'] ) && is_array( $overrides['matrixArgs'] ) ? $overrides['matrixArgs'] : [];
		$panel       = FeatureToggleService::get_panel_state( $matrix_args );
		$row         = $panel['features'][ $feature_id ] ?? null;

		if ( ! is_array( $row ) ) {
			return [
				'allowed'      => false,
				'code'         => 'UNKNOWN_FEATURE',
				'message'      => 'قابلیت در رجیستری مشترک تعریف نشده است.',
				'ceiling'      => true,
				'entitled'     => false,
				'releaseReady' => false,
				'adminEnabled' => false,
			];
		}

		$entitled      = ! empty( $row['entitled'] );
		$admin_enabled = ! empty( $row['admin_enabled'] );
		$release_ready = ( 'RELEASE_GATE_RESTRICTED' !== ( $row['status'] ?? '' ) )
			&& ( 'RELEASE_GATE_RESTRICTED' !== ( $row['badge'] ?? '' ) );

		if ( ! $release_ready ) {
			return [
				'allowed'      => false,
				'code'         => 'RELEASE_GATE_RESTRICTED',
				'message'      => 'این قابلیت هنوز Gate انتشار خود را پاس نکرده است.',
				'ceiling'      => true,
				'entitled'     => $entitled,
				'releaseReady' => false,
				'adminEnabled' => $admin_enabled,
			];
		}

		if ( ! $entitled ) {
			return [
				'allowed'      => false,
				'code'         => 'FEATURE_NOT_ENTITLED',
				'message'      => 'این قابلیت در مجوز خریداری‌شده سایت وجود ندارد.',
				'ceiling'      => true,
				'entitled'     => false,
				'releaseReady' => true,
				'adminEnabled' => $admin_enabled,
			];
		}

		if ( ! $admin_enabled || empty( $row['is_active'] ) ) {
			return [
				'allowed'      => false,
				'code'         => 'FEATURE_DISABLED_BY_ADMIN',
				'message'      => 'این قابلیت توسط مدیر سایت غیرفعال شده است.',
				'ceiling'      => true,
				'entitled'     => true,
				'releaseReady' => true,
				'adminEnabled' => false,
			];
		}

		return [
			'allowed'      => true,
			'code'         => 'ACTIVE',
			'message'      => 'فعال',
			'ceiling'      => true,
			'entitled'     => true,
			'releaseReady' => true,
			'adminEnabled' => true,
		];
	}

	/**
	 * Uniformly enforces both gates across UI, route, API, write, and job surfaces.
	 *
	 * @param array<string, mixed> $overrides
	 * @return true|\WP_Error
	 */
	public static function enforce_gate( string $feature_id, string $surface = 'api', array $overrides = [] ) {
		$eval = self::evaluate_gate( $feature_id, $overrides );
		if ( ! empty( $eval['allowed'] ) ) {
			return true;
		}
		return new \WP_Error(
			$eval['code'],
			$eval['message'],
			[
				'status'  => 403,
				'surface' => $surface,
				'feature' => $feature_id,
			]
		);
	}
}

}
