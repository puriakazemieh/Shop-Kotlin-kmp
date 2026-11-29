<?php
/**
 * Real WordPress Behavioral Verification for P04-WORDPRESS-CODE-051:
 * Canonical WordPress REST & Client Manifest Contract across Theme-only,
 * Plugin-only, and Co-install for Kotlin PWA/Android clients.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-wp-kotlin-contract-051.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Rest\RestInfrastructure;

$passed = 0;
$failed = 0;

function assert_051( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

$orig_theme   = get_option( 'stylesheet' );
$orig_plugins = get_option( 'active_plugins', [] );
$orig_toggles = get_option( 'cb_manifest_features', null );

try {
	$modes = [
		[ 'label' => 'plugin', 'theme' => 'twentytwentyfour', 'plugin' => true ],
		[ 'label' => 'theme', 'theme' => 'carmilla-theme', 'plugin' => false ],
		[ 'label' => 'co-install', 'theme' => 'carmilla-theme', 'plugin' => true ],
	];

	foreach ( $modes as $m ) {
		switch_theme( $m['theme'] );
		if ( $m['plugin'] ) {
			activate_plugin( 'carmilla-bridge/carmilla-bridge.php', '', false, true );
		} else {
			deactivate_plugins( 'carmilla-bridge/carmilla-bridge.php', true );
		}

		// Direct canonical manifest payload parity
		$payload = RestInfrastructure::get_manifest_payload();
		assert_051( 1 === ( $payload['schemaVersion'] ?? 0 ), "{$m['label']}: schemaVersion is 1" );
		assert_051( 'WORDPRESS' === ( $payload['backendProfile'] ?? '' ), "{$m['label']}: backendProfile is WORDPRESS" );
		assert_051( ! empty( $payload['tenantId'] ), "{$m['label']}: tenantId is non-empty" );
		assert_051( is_array( $payload['features'] ?? null ), "{$m['label']}: features map present" );

		// ETag & 304 Not Modified
		$res1 = RestInfrastructure::get_manifest_response( new WP_REST_Request( 'GET', '/carmilla/v1/client-manifest' ) );
		$etag = $res1->get_headers()['ETag'] ?? '';
		assert_051( 200 === $res1->get_status() && '' !== $etag, "{$m['label']}: client-manifest returns 200 + ETag" );

		$req304 = new WP_REST_Request( 'GET', '/carmilla/v1/client-manifest' );
		$req304->set_header( 'If-None-Match', $etag );
		$res304 = RestInfrastructure::get_manifest_response( $req304 );
		assert_051( 304 === $res304->get_status(), "{$m['label']}: client-manifest supports ETag 304" );
	}

	// Feature-off sync check
	update_option( 'cb_manifest_features', [ 'academy.core' => false ] );
	$payload_off = RestInfrastructure::get_manifest_payload();
	assert_051( false === ( $payload_off['features']['academy.core'] ?? true ), 'Feature toggle OFF reflects in canonical client-manifest' );

	// Negative 401/403 check on unauthenticated/subscriber request
	wp_set_current_user( 0 );
	$r_anon = rest_do_request( new WP_REST_Request( 'GET', '/carmilla/v1/api/builder/identity' ) );
	assert_051( in_array( $r_anon->get_status(), [ 401, 403 ], true ), 'Unauthenticated protected endpoint returns 401/403' );
} finally {
	switch_theme( $orig_theme ?: 'carmilla-theme' );
	update_option( 'active_plugins', $orig_plugins );
	if ( null === $orig_toggles ) {
		delete_option( 'cb_manifest_features' );
	} else {
		update_option( 'cb_manifest_features', $orig_toggles );
	}
}

echo "P04-WORDPRESS-CODE-051: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
