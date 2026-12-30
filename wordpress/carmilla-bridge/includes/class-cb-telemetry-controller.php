<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Privacy-first aggregate telemetry; no user, payment or free-text payload is stored. */
class Carmilla_Bridge_Telemetry_Controller {
	private const OPTION = 'cb_telemetry_aggregate_v1';
	private const EVENTS = array( 'app_activated', 'pwa_installed', 'catalog_viewed', 'cart_changed', 'checkout_started', 'checkout_result', 'app_error', 'support_opened' );

	public function register_routes(): void {
		register_rest_route( CB_REST_NAMESPACE, '/telemetry/events', array(
			'methods' => 'POST', 'callback' => array( $this, 'capture' ),
			'permission_callback' => '__return_true',
		) );
	}
	public function capture( WP_REST_Request $request ) {
		$body = $request->get_json_params();
		if ( is_string( $body['name'] ?? null ) && 0 === strpos( $body['name'], 'academy_' )
			&& class_exists( '\Carmilla\Core\Academy\AcademyMetrics' ) ) {
			return \Carmilla\Core\Academy\AcademyMetrics::capture( $request );
		}
		if ( ! is_array( $body ) || true !== ( $body['consent'] ?? null ) || ! in_array( $body['name'] ?? '', self::EVENTS, true ) ) {
			return new WP_Error( 'cb_telemetry_rejected', 'Telemetry event rejected.', array( 'status' => 400 ) );
		}
		$client = $body['client'] ?? null;
		$tenant = $body['tenantId'] ?? null;
		$configured = sanitize_key( (string) get_option( 'cb_manifest_tenant_id', 'local-default' ) );
		if ( ! in_array( $client, array( 'pwa', 'android', 'web' ), true ) || '' === $configured || $configured !== $tenant ) {
			return new WP_Error( 'cb_telemetry_rejected', 'Telemetry context rejected.', array( 'status' => 400 ) );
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
				return new WP_Error( 'cb_telemetry_origin', 'Telemetry origin rejected.', array( 'status' => 403 ) );
			}
		}

		// Best-effort per-client-type minute cap, without retaining visitor identifiers.
		$bucket = 'cb_telemetry_minute_' . $client . '_' . gmdate( 'YmdHi' );
		$count = (int) get_transient( $bucket );
		if ( $count >= 120 ) {
			return new WP_Error( 'cb_telemetry_limited', 'Telemetry limit reached.', array( 'status' => 429 ) );
		}
		set_transient( $bucket, $count + 1, MINUTE_IN_SECONDS );
		$aggregate = $this->prune_expired_buckets( get_option( self::OPTION, array() ) ); $key = gmdate( 'Y-m-d' ) . '|' . $tenant . '|' . $client . '|' . $body['name'];
		$aggregate[ $key ] = isset( $aggregate[ $key ] ) ? (int) $aggregate[ $key ] + 1 : 1;
		update_option( self::OPTION, $aggregate, false );
		return new WP_REST_Response( array( 'accepted' => true ), 202 );
	}
	private function prune_expired_buckets( $aggregate ): array {
		if ( ! is_array( $aggregate ) ) { return array(); }
		$cutoff = gmdate( 'Y-m-d', strtotime( '-90 days' ) );
		foreach ( array_keys( $aggregate ) as $key ) {
			$date = substr( (string) $key, 0, 10 );
			if ( $date < $cutoff ) { unset( $aggregate[ $key ] ); }
		}
		return $aggregate;
	}
	public function register_admin_page(): void {
		add_submenu_page( 'carmilla-settings', 'Carmilla Telemetry', 'Telemetry', 'manage_options', 'carmilla-telemetry', array( $this, 'render_admin_page' ) );
	}
	public function render_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$aggregate = get_option( self::OPTION, array() ); ?>
		<div class="wrap"><h1>Carmilla Telemetry</h1><p>Only consented, aggregated and redacted synthetic/product events are shown.</p><table class="widefat"><thead><tr><th>Bucket</th><th>Count</th></tr></thead><tbody><?php foreach ( $aggregate as $key => $count ) : ?><tr><td><?php echo esc_html( $key ); ?></td><td><?php echo esc_html( (string) $count ); ?></td></tr><?php endforeach; ?></tbody></table></div><?php
	}
}

if ( ! class_exists( 'CB_Telemetry_Controller', false ) ) { class_alias( 'Carmilla_Bridge_Telemetry_Controller', 'CB_Telemetry_Controller' ); }
