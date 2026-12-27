<?php
namespace Carmilla\Core\Lifecycle;

use Carmilla\Core\Entitlement\EntitlementResolver;
use Carmilla\Core\Migration\SchemaRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\HostAdoptionService', false ) ) {

/**
 * Host Adoption, Schema Compatibility & Explicit Authority Transfer Service.
 *
 * Adopts existing site metadata/options/version across Theme-only, Co-install,
 * and Plugin-only transitions WITHOUT duplicating domain data, enforces schema
 * downgrade fail-closed checks, and validates explicit license transfers.
 *
 * Part of Task P04-WORDPRESS-DATA-042.
 */
class HostAdoptionService {

	public const OPT_ADOPTION_STATE    = 'carmilla_host_adoption';
	public const OPT_AUTHORITY_HISTORY = 'carmilla_host_authority_history';
	public const VALID_HOSTS           = [ 'theme', 'plugin', 'co-install' ];

	/**
	 * Adopts existing site metadata/schema for the target host without copying domain data.
	 *
	 * @param string               $target_host 'theme'|'plugin'|'co-install'
	 * @param array<string, mixed> $options     Optional schema_target_version override for testing.
	 * @return array<string, mixed>
	 */
	public static function adopt_existing_site_state( string $target_host, array $options = [] ): array {
		if ( ! in_array( $target_host, self::VALID_HOSTS, true ) ) {
			return [
				'ok'     => false,
				'code'   => 'INVALID_HOST',
				'status' => 400,
			];
		}

		$current_schema = SchemaRunner::get_current_schema_version();
		$target_schema  = (string) ( $options['schema_target_version'] ?? SchemaRunner::CURRENT_SCHEMA_VERSION );

		// Fail-closed on incompatible schema downgrade (no writes!)
		if ( version_compare( $current_schema, $target_schema, '>' ) ) {
			return [
				'ok'             => false,
				'code'           => 'INCOMPATIBLE_SCHEMA_DOWNGRADE',
				'status'         => 409,
				'current_schema' => $current_schema,
				'target_schema'  => $target_schema,
			];
		}

		if ( version_compare( $current_schema, $target_schema, '<' ) ) {
			$mig = SchemaRunner::run_migrations( [ 'force_run' => true, 'target_version' => $target_schema ] );
			if ( empty( $mig['success'] ) ) {
				return [
					'ok'     => false,
					'code'   => 'MIGRATION_FAILED',
					'status' => 500,
					'detail' => $mig,
				];
			}
		}

		$state = [
			'active_host'     => $target_host,
			'schema_version'  => SchemaRunner::get_current_schema_version(),
			'manifest_ver'    => (string) get_option( 'cb_manifest_version', '2026.08.1' ),
			'adopted_at'      => time(),
			'data_duplicated' => false,
		];
		update_option( self::OPT_ADOPTION_STATE, $state );

		return [
			'ok'    => true,
			'code'  => 'ADOPTED',
			'state' => $state,
		];
	}

	/**
	 * Transfers host authority explicitly, optionally validating an explicit license transfer.
	 *
	 * @param string                    $from_host
	 * @param string                    $to_host
	 * @param array<string, mixed>|null $explicit_license_claims
	 * @return array<string, mixed>
	 */
	public static function transfer_host_authority(
		string $from_host,
		string $to_host,
		?array $explicit_license_claims = null
	): array {
		if ( ! in_array( $from_host, self::VALID_HOSTS, true ) || ! in_array( $to_host, self::VALID_HOSTS, true ) ) {
			return [ 'ok' => false, 'code' => 'INVALID_HOST', 'status' => 400 ];
		}

		if ( null !== $explicit_license_claims ) {
			if ( ! EntitlementResolver::validate_license( $explicit_license_claims, false ) ) {
				return [
					'ok'     => false,
					'code'   => 'INVALID_LICENSE_TRANSFER',
					'status' => 403,
				];
			}
			update_option( 'carmilla_license_claims', $explicit_license_claims );
		}

		$adoption = self::adopt_existing_site_state( $to_host );
		if ( empty( $adoption['ok'] ) ) {
			return $adoption;
		}

		$history = get_option( self::OPT_AUTHORITY_HISTORY, [] );
		if ( ! is_array( $history ) ) {
			$history = [];
		}
		$history[] = [
			'from'           => $from_host,
			'to'             => $to_host,
			'schema_version' => $adoption['state']['schema_version'],
			'transferred_at' => time(),
		];
		if ( count( $history ) > 20 ) {
			$history = array_slice( $history, -20 );
		}
		update_option( self::OPT_AUTHORITY_HISTORY, $history );

		return [
			'ok'      => true,
			'code'    => 'TRANSFERRED',
			'from'    => $from_host,
			'to'      => $to_host,
			'state'   => $adoption['state'],
		];
	}

	/**
	 * Computes deterministic IDs, counts & SHA-256 checksum over domain entities
	 * to prove zero data loss or duplication across host transitions.
	 *
	 * @return array<string, mixed>
	 */
	public static function compute_domain_snapshot(): array {
		global $wpdb;

		$cpts   = [ 'cb_course', 'cb_therapist', 'cb_appointment', 'cb_psychtest' ];
		$counts = [];
		$ids    = [];

		foreach ( $cpts as $cpt ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT ID, post_title, post_status FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID ASC",
					$cpt
				),
				ARRAY_A
			);
			$counts[ $cpt ] = is_array( $rows ) ? count( $rows ) : 0;
			$ids[ $cpt ]    = is_array( $rows ) ? array_map( static function ( $r ) { return (int) $r['ID']; }, $rows ) : [];
		}

		$bookings_table = $wpdb->prefix . 'cb_bookings';
		$bookings_count = 0;
		$has_bookings   = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $bookings_table ) );
		if ( $has_bookings ) {
			$bookings_count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $bookings_table ) );
		}

		$payload = [
			'counts'         => $counts,
			'ids'            => $ids,
			'bookings_count' => $bookings_count,
			'schema_version' => SchemaRunner::get_current_schema_version(),
		];

		return [
			'counts'         => $counts,
			'ids'            => $ids,
			'bookings_count' => $bookings_count,
			'checksum'       => hash( 'sha256', wp_json_encode( $payload ) ?: '' ),
		];
	}
}

}
