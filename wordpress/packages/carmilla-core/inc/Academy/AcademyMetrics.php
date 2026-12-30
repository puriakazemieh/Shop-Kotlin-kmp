<?php
namespace Carmilla\Core\Academy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Anonymous per-day totals. The original request is never persisted. */
final class AcademyMetrics {
	private const OPTION = 'cb_telemetry_aggregate_v1';
	private const EVENTS = [
		'academy_view', 'academy_enroll', 'academy_start',
		'academy_complete', 'academy_quiz', 'academy_certificate',
	];

	public static function capture( \WP_REST_Request $request ) {
		if ( ! CourseCatalogService::is_enabled() ) {
			return new \WP_Error( 'academy_disabled', 'Unavailable', [ 'status' => 403 ] );
		}
		$body = $request->get_json_params();
		if ( ! is_array( $body ) || true !== ( $body['consent'] ?? null ) || ! in_array( $body['name'] ?? '', self::EVENTS, true ) ) {
			return new \WP_Error( 'cb_telemetry_rejected', 'Telemetry event rejected.', array( 'status' => 400 ) );
		}
		$client = $body['client'] ?? null;
		$tenant = $body['tenantId'] ?? null;
		$configured = sanitize_key( (string) get_option( 'cb_manifest_tenant_id', 'local-default' ) );
		if ( ! in_array( $client, array( 'pwa', 'android', 'web' ), true ) || '' === $configured || $configured !== $tenant ) {
			return new \WP_Error( 'cb_telemetry_rejected', 'Telemetry context rejected.', array( 'status' => 400 ) );
		}

		// Browser CORS response headers alone do not prevent writes.
		$origin = $request->get_header( 'origin' );
		if ( 'android' !== $client || null !== $origin ) {
			$site = wp_parse_url( home_url() );
			$site_origin = $site['scheme'] . '://' . $site['host'] . ( isset( $site['port'] ) ? ':' . $site['port'] : '' );
			$allowed = (array) apply_filters( 'carmilla_bridge_allowed_origins', array( $site_origin ) );
			if ( defined( 'CB_ALLOWED_ORIGINS' ) ) {
				$allowed = array_merge( $allowed, array_map( 'trim', explode( ',', CB_ALLOWED_ORIGINS ) ) );
			}
			if ( ! $origin || ! in_array( $origin, $allowed, true ) ) {
				return new \WP_Error( 'cb_telemetry_origin', 'Telemetry origin rejected.', array( 'status' => 403 ) );
			}
		}

		// Best-effort per-client-type minute cap, without retaining visitor identifiers.
		$bucket = 'cb_telemetry_minute_' . $client . '_' . gmdate( 'YmdHi' );
		$count = (int) get_transient( $bucket );
		if ( $count >= 120 ) {
			return new \WP_Error( 'cb_telemetry_limited', 'Telemetry limit reached.', array( 'status' => 429 ) );
		}
		set_transient( $bucket, $count + 1, MINUTE_IN_SECONDS );
		$aggregate = self::prune_expired_buckets( get_option( self::OPTION, array() ) ); $key = gmdate( 'Y-m-d' ) . '|' . $tenant . '|' . $client . '|' . $body['name'];
		$aggregate[ $key ] = isset( $aggregate[ $key ] ) ? (int) $aggregate[ $key ] + 1 : 1;
		update_option( self::OPTION, $aggregate, false );
		return new \WP_REST_Response( array( 'accepted' => true ), 202 );
	}
	private static function prune_expired_buckets( $aggregate ): array {
		if ( ! is_array( $aggregate ) ) { return array(); }
		$cutoff = gmdate( 'Y-m-d', strtotime( '-90 days' ) );
		foreach ( array_keys( $aggregate ) as $key ) {
			$date = substr( (string) $key, 0, 10 );
			if ( $date < $cutoff ) { unset( $aggregate[ $key ] ); }
		}
		return $aggregate;
	}
}

// Supply the existing endpoint when Bridge has not registered its controller.
add_action( 'rest_api_init', static function ( $server ) {
	$namespace = \Carmilla\Core\Rest\RestInfrastructure::NAMESPACE;
	if ( isset( $server->get_routes()[ '/' . $namespace . '/telemetry/events' ] ) ) {
		return;
	}
	register_rest_route( $namespace, '/telemetry/events', [
		'methods' => 'POST',
		'permission_callback' => '__return_true',
		'callback' => [ AcademyMetrics::class, 'capture' ],
	] );
}, 99 );
