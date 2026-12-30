<?php
/**
 * Real WordPress Verification for P04-WPPLUGIN-CODE-033
 * Site Identity, App Builder Pairing, Anti-Replay, Cross-Site & SSRF Protection.
 *
 * Run inside WordPress container:
 *   php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-builder-pairing-033.php
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Builder\BuilderPairingService;

$passed = 0;
$failed = 0;

function assert_033( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

$plugin_file       = 'carmilla-bridge/carmilla-bridge.php';
$was_bridge_active = is_plugin_active( $plugin_file );
$orig_theme        = get_stylesheet();
$orig_claims       = get_option( 'carmilla_license_claims', null );
$orig_pairing      = get_option( BuilderPairingService::OPT_PAIRING_STATE, null );
$orig_audit        = get_option( BuilderPairingService::OPT_PAIRING_AUDIT, null );

try {
	$admin_id = username_exists( 'qa_builder_033_admin' );
	if ( ! $admin_id ) {
		$admin_id = wp_create_user( 'qa_builder_033_admin', 'Pass123456!', 'qa_builder_033_admin@example.com' );
	}
	( new WP_User( $admin_id ) )->set_role( 'administrator' );

	$sub_id = username_exists( 'qa_builder_033_sub' );
	if ( ! $sub_id ) {
		$sub_id = wp_create_user( 'qa_builder_033_sub', 'Pass123456!', 'qa_builder_033_sub@example.com' );
	}
	( new WP_User( $sub_id ) )->set_role( 'subscriber' );

	$server = rest_get_server();
	$routes = $server->get_routes();
	assert_033( ! empty( $routes['/carmilla/v1/api/builder/identity'] ) && count( $routes['/carmilla/v1/api/builder/identity'] ) === 1, 'REST /api/builder/identity registered once' );

	// 1. Subscriber blocked from builder pairing
	wp_set_current_user( $sub_id );
	$res_sub = $server->dispatch( new WP_REST_Request( 'GET', '/carmilla/v1/api/builder/identity' ) );
	assert_033( 403 === $res_sub->get_status(), 'Subscriber blocked from /api/builder/identity (403)' );

	delete_option( 'carmilla_license_claims' );
	assert_033( ! BuilderPairingService::is_builder_target_allowed( 'pwa' ), 'Absent claims do not grant builder access' );
	update_option( 'carmilla_license_claims', array( 'builders' => array( 'pwa' => 'false' ) ) );
	assert_033( ! BuilderPairingService::is_builder_target_allowed( 'pwa' ), 'String false does not grant builder access' );
	update_option( 'carmilla_license_claims', array( 'status' => 'active', 'site_url' => get_site_url() ) );
	assert_033( ! BuilderPairingService::is_builder_target_allowed( 'pwa' ), 'Active site without builder purchase is denied' );

	// 2. Builder target entitlement isolation (android entitled, ios NOT entitled)
	wp_set_current_user( $admin_id );
	update_option( 'carmilla_license_claims', array(
		'status'   => 'active',
		'site_url' => get_site_url(),
		'builders' => array( 'android' => true, 'ios' => false, 'pwa' => true, 'desktop' => false ),
	) );
	assert_033( BuilderPairingService::is_builder_target_allowed( 'android' ), 'Entitled android builder target allowed' );
	assert_033( ! BuilderPairingService::is_builder_target_allowed( 'ios' ), 'Unentitled ios builder target denied' );

	$req_ios = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/pair' );
	$req_ios->set_header( 'content-type', 'application/json' );
	$req_ios->set_body( wp_json_encode( array( 'runnerOrigin' => 'fake://runner.local', 'target' => 'ios' ) ) );
	$res_ios = $server->dispatch( $req_ios );
	assert_033( 403 === $res_ios->get_status() && 'TARGET_NOT_ENTITLED' === ( $res_ios->get_data()['errorCode'] ?? '' ), 'Pairing unentitled ios target rejected (TARGET_NOT_ENTITLED)' );

	// 3. SSRF & Untrusted origin rejected
	foreach ( array( 'http://169.254.169.254/latest', 'http://192.168.1.10:8080', 'https://evil.example.invalid' ) as $bad_origin ) {
		$req_bad = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/pair' );
		$req_bad->set_header( 'content-type', 'application/json' );
		$req_bad->set_body( wp_json_encode( array( 'runnerOrigin' => $bad_origin ) ) );
		$res_bad = $server->dispatch( $req_bad );
		assert_033( 403 === $res_bad->get_status(), "Untrusted/SSRF origin rejected: {$bad_origin}" );
	}

	// 4. Valid pairing with fake runner (Theme-only and Plugin-only)
	if ( $was_bridge_active ) {
		deactivate_plugins( $plugin_file, true );
	}
	switch_theme( 'carmilla-theme' );
	$req_pair = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/pair' );
	$req_pair->set_header( 'content-type', 'application/json' );
	$req_pair->set_body( wp_json_encode( array( 'runnerOrigin' => 'fake://runner.local', 'target' => 'android' ) ) );
	$res_pair  = $server->dispatch( $req_pair );
	$pair_data = $res_pair->get_data();
	$token     = (string) ( $pair_data['pairingToken'] ?? '' );
	assert_033( 201 === $res_pair->get_status() && 'PAIRED' === ( $pair_data['status'] ?? '' ) && '' !== $token && 'theme' === ( $pair_data['hostMode'] ?? '' ), 'Theme-only pairing succeeds without Bridge' );

	// Raw token never leaked in identity endpoint
	$res_id = $server->dispatch( new WP_REST_Request( 'GET', '/carmilla/v1/api/builder/identity' ) );
	$id_str = wp_json_encode( $res_id->get_data() );
	assert_033( false === strpos( $id_str, $token ), 'Identity diagnostics never leaks raw pairing token' );

	// 5. Verify token + anti-replay + cross-site + origin mismatch
	$req_ok = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/verify' );
	$req_ok->set_header( 'content-type', 'application/json' );
	$req_ok->set_body( wp_json_encode( array(
		'pairingToken' => $token,
		'siteUrl'      => get_site_url(),
		'origin'       => 'fake://runner.local',
		'nonce'        => 'nonce-033-1',
	) ) );
	$res_ok = $server->dispatch( $req_ok );
	assert_033( 200 === $res_ok->get_status() && ! empty( $res_ok->get_data()['verified'] ), 'Valid pairing token & nonce verified' );

	// Replay same nonce -> 409 TOKEN_REPLAY_REJECTED
	$res_replay = $server->dispatch( $req_ok );
	assert_033( 409 === $res_replay->get_status() && 'TOKEN_REPLAY_REJECTED' === ( $res_replay->get_data()['errorCode'] ?? '' ), 'Replay nonce rejected (409 TOKEN_REPLAY_REJECTED)' );

	// Cross-site -> 403 CROSS_SITE_REJECTED
	$req_cross = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/verify' );
	$req_cross->set_header( 'content-type', 'application/json' );
	$req_cross->set_body( wp_json_encode( array(
		'pairingToken' => $token,
		'siteUrl'      => 'https://other-site.example.invalid',
		'origin'       => 'fake://runner.local',
		'nonce'        => 'nonce-033-2',
	) ) );
	$res_cross = $server->dispatch( $req_cross );
	assert_033( 403 === $res_cross->get_status() && 'CROSS_SITE_REJECTED' === ( $res_cross->get_data()['errorCode'] ?? '' ), 'Cross-site token rejected (403 CROSS_SITE_REJECTED)' );

	// Origin mismatch -> 403 ORIGIN_MISMATCH
	$req_orig = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/verify' );
	$req_orig->set_header( 'content-type', 'application/json' );
	$req_orig->set_body( wp_json_encode( array(
		'pairingToken' => $token,
		'siteUrl'      => get_site_url(),
		'origin'       => 'https://localhost',
		'nonce'        => 'nonce-033-3',
	) ) );
	$res_orig = $server->dispatch( $req_orig );
	assert_033( 403 === $res_orig->get_status() && 'ORIGIN_MISMATCH' === ( $res_orig->get_data()['errorCode'] ?? '' ), 'Origin mismatch rejected (403 ORIGIN_MISMATCH)' );

	// 6. Token rotation invalidates old token; Plugin-only pairing works without Carmilla Theme
	activate_plugin( $plugin_file, '', false, true );
	switch_theme( 'twentytwentyfour' );
	$res_rot   = $server->dispatch( new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/rotate' ) );
	$new_token = (string) ( $res_rot->get_data()['pairingToken'] ?? '' );
	assert_033( 200 === $res_rot->get_status() && '' !== $new_token && $new_token !== $token && 'plugin' === ( $res_rot->get_data()['hostMode'] ?? '' ), 'Plugin-only token rotation succeeds on Twenty Twenty-Four' );

	$req_old = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/verify' );
	$req_old->set_header( 'content-type', 'application/json' );
	$req_old->set_body( wp_json_encode( array(
		'pairingToken' => $token,
		'siteUrl'      => get_site_url(),
		'origin'       => 'fake://runner.local',
		'nonce'        => 'nonce-033-4',
	) ) );
	$res_old = $server->dispatch( $req_old );
	assert_033( 401 === $res_old->get_status() && 'INVALID_TOKEN' === ( $res_old->get_data()['errorCode'] ?? '' ), 'Old token rejected after rotation' );

	// 7. Revoke invalidates pairing
	$res_rev = $server->dispatch( new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/revoke' ) );
	assert_033( 200 === $res_rev->get_status() && 'REVOKED' === ( $res_rev->get_data()['status'] ?? '' ), 'Pairing revoked cleanly' );
} finally {
	switch_theme( $orig_theme ?: 'carmilla-theme' );
	if ( $was_bridge_active && ! is_plugin_active( $plugin_file ) ) {
		activate_plugin( $plugin_file, '', false, true );
	}
	if ( null === $orig_claims ) {
		delete_option( 'carmilla_license_claims' );
	} else {
		update_option( 'carmilla_license_claims', $orig_claims );
	}
	if ( null === $orig_pairing ) {
		delete_option( BuilderPairingService::OPT_PAIRING_STATE );
	} else {
		update_option( BuilderPairingService::OPT_PAIRING_STATE, $orig_pairing );
	}
	if ( null === $orig_audit ) {
		delete_option( BuilderPairingService::OPT_PAIRING_AUDIT );
	} else {
		update_option( BuilderPairingService::OPT_PAIRING_AUDIT, $orig_audit );
	}
	wp_set_current_user( 0 );
}

echo "P04-WPPLUGIN-CODE-033: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
