<?php
namespace Carmilla\Core\Lifecycle;

use Carmilla\Core\Migration\SchemaRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\KernelArbitrator', false ) ) {

/**
 * Co-Install Bootstrap Arbitration & Semantic Compatibility Matrix.
 *
 * Ensures that when Carmilla Theme and Carmilla Bridge are co-installed,
 * exactly one compatible kernel authority is selected deterministically
 * regardless of plugin/theme load order, and incompatible version mismatches
 * fail closed with actionable diagnostics without running duplicate migrations.
 *
 * Part of Task P04-WORDPRESS-CODE-032.
 */
class KernelArbitrator {

	public const SUPPORTED_API_VERSION = 1;

	/**
	 * Registered host candidates for the current request.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $candidates = [];

	/**
	 * Compatibility / mismatch diagnostics recorded during arbitration.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private static array $mismatches = [];

	/**
	 * Currently selected authority host ('plugin'|'theme'|null).
	 */
	private static ?string $selected_authority = null;

	private static bool $notice_hooked = false;

	/**
	 * Registers a host candidate and evaluates its semantic compatibility.
	 *
	 * @param string               $host            'plugin'|'theme'
	 * @param string               $product_version Host product version.
	 * @param array<string, mixed> $meta            Optional kernel_version, api_version, schema_version overrides.
	 * @return array<string, mixed> Compatibility evaluation result.
	 */
	public static function register_candidate( string $host, string $product_version, array $meta = [] ): array {
		$kernel_version = (string) ( $meta['kernel_version'] ?? \Carmilla_Kernel::VERSION );
		$api_version    = (int) ( $meta['api_version'] ?? self::SUPPORTED_API_VERSION );
		$schema_version = (string) ( $meta['schema_version'] ?? SchemaRunner::CURRENT_SCHEMA_VERSION );

		$candidate = [
			'host'            => $host,
			'product_version' => $product_version,
			'kernel_version'  => $kernel_version,
			'api_version'     => $api_version,
			'schema_version'  => $schema_version,
		];

		$compat                  = self::evaluate_compatibility( $candidate );
		$candidate['compatible'] = $compat['compatible'];
		$candidate['reason']     = $compat['reason'];
		$candidate['code']       = $compat['code'];

		self::$candidates[ $host ] = $candidate;

		if ( ! $compat['compatible'] ) {
			self::$mismatches[] = $candidate;
			self::hook_admin_notice();
		} else {
			self::recompute_authority();
		}

		return $candidate;
	}

	/**
	 * Evaluates semantic compatibility of a candidate against active kernel & DB schema.
	 *
	 * @param array<string, mixed> $candidate
	 * @return array{compatible: bool, code: string, reason: string}
	 */
	public static function evaluate_compatibility( array $candidate ): array {
		$active_major    = (int) explode( '.', \Carmilla_Kernel::VERSION )[0];
		$candidate_major = (int) explode( '.', (string) $candidate['kernel_version'] )[0];

		if ( $candidate_major !== $active_major ) {
			return [
				'compatible' => false,
				'code'       => 'INCOMPATIBLE_KERNEL_MAJOR',
				'reason'     => sprintf(
					'نسخه هسته میزبان %s (%s) با نسخه اصلی هسته (%s) سازگار نیست.',
					(string) $candidate['host'],
					(string) $candidate['kernel_version'],
					\Carmilla_Kernel::VERSION
				),
			];
		}

		if ( (int) $candidate['api_version'] !== self::SUPPORTED_API_VERSION ) {
			return [
				'compatible' => false,
				'code'       => 'INCOMPATIBLE_API_VERSION',
				'reason'     => sprintf(
					'نسخه API میزبان %s (%d) با API پشتیبانی‌شده (%d) سازگار نیست.',
					(string) $candidate['host'],
					(int) $candidate['api_version'],
					self::SUPPORTED_API_VERSION
				),
			];
		}

		$db_schema = SchemaRunner::get_current_schema_version();
		if ( '0.0.0' !== $db_schema && version_compare( $db_schema, (string) $candidate['schema_version'], '>' ) ) {
			return [
				'compatible' => false,
				'code'       => 'INCOMPATIBLE_SCHEMA_VERSION',
				'reason'     => sprintf(
					'نسخه پایگاه داده (%s) جلوتر از نسخه schema میزبان %s (%s) است؛ downgrade مجاز نیست.',
					$db_schema,
					(string) $candidate['host'],
					(string) $candidate['schema_version']
				),
			];
		}

		return [
			'compatible' => true,
			'code'       => 'COMPATIBLE',
			'reason'     => '',
		];
	}

	/**
	 * Deterministically selects the winning compatible authority regardless of load order.
	 */
	private static function recompute_authority(): void {
		$compatible = array_values( array_filter( self::$candidates, static function ( $c ) {
			return ! empty( $c['compatible'] );
		} ) );

		if ( empty( $compatible ) ) {
			self::$selected_authority = null;
			return;
		}

		usort( $compatible, static function ( array $a, array $b ): int {
			$cmp = version_compare( (string) $b['kernel_version'], (string) $a['kernel_version'] );
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			// Deterministic tie-breaker: plugin before theme regardless of registration order
			$rank = static function ( string $host ): int {
				return 'plugin' === $host ? 0 : 1;
			};
			return $rank( (string) $a['host'] ) <=> $rank( (string) $b['host'] );
		} );

		self::$selected_authority = (string) $compatible[0]['host'];
	}

	public static function get_selected_authority(): ?string {
		return self::$selected_authority;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_report(): array {
		return [
			'authority'         => self::$selected_authority,
			'kernel_version'    => \Carmilla_Kernel::VERSION,
			'api_version'       => self::SUPPORTED_API_VERSION,
			'schema_version'    => SchemaRunner::get_current_schema_version(),
			'candidates'        => self::$candidates,
			'mismatches'        => self::$mismatches,
			'has_incompatible'  => ! empty( self::$mismatches ),
		];
	}

	private static function hook_admin_notice(): void {
		if ( self::$notice_hooked || ! function_exists( 'add_action' ) ) {
			return;
		}
		self::$notice_hooked = true;
		add_action( 'admin_notices', [ self::class, 'render_admin_notices' ] );
	}

	public static function render_admin_notices(): void {
		if ( empty( self::$mismatches ) ) {
			return;
		}
		foreach ( self::$mismatches as $m ) {
			echo '<div class="notice notice-error carmilla-arbitration-notice"><p><strong>Carmilla Kernel Compatibility Error ('
				. esc_html( (string) $m['code'] ) . '):</strong> '
				. esc_html( (string) $m['reason'] )
				. '</p></div>';
		}
	}

	public static function reset(): void {
		self::$candidates         = [];
		self::$mismatches         = [];
		self::$selected_authority = null;
	}
}

}
