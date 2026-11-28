<?php
/**
 * Real WordPress Behavioral Verification for P04-WPPLUGIN-CODE-047:
 * Independent App Builder Panel in Carmilla Bridge (Plugin-only on Twenty Twenty-Four
 * & Co-install shared state without duplicate jobs/quota).
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/tests/test-plugin-builder-panel-047.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Builder\BuilderJobService;
use Carmilla\Core\Builder\BuilderPairingService;

$passed = 0;
$failed = 0;

function assert_047( bool $cond, string $msg ): void {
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
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_toggles = get_option( 'carmilla_feature_toggles', null );
$orig_pairing = get_option( BuilderPairingService::OPT_PAIRING_STATE, null );
$orig_jobs    = get_option( BuilderJobService::OPT_JOBS, null );
$orig_brand   = get_option( 'carmilla_builder_brand', null );

try {
	activate_plugin( 'carmilla-bridge/carmilla-bridge.php', '', false, true );
	switch_theme( 'twentytwentyfour' );
	delete_option( BuilderPairingService::OPT_PAIRING_STATE );
	delete_option( BuilderJobService::OPT_JOBS );

	$admin_users = get_users( [ 'role' => 'administrator', 'number' => 1 ] );
	$admin_id    = ! empty( $admin_users ) ? $admin_users[0]->ID : 1;
	$sub_user    = get_user_by( 'login', 'carmilla_test_sub_047' );
	if ( ! $sub_user ) {
		$sub_id   = wp_create_user( 'carmilla_test_sub_047', 'TestPass1234!', 'sub047@example.test' );
		$sub_user = get_user_by( 'id', $sub_id );
	}
	$sub_user->set_role( 'subscriber' );

	// Entitle android + pwa only (ios + desktop NOT entitled)
	update_option( 'carmilla_license_claims', [
		'status'   => 'active',
		'site_url' => get_site_url(),
		'builders' => [ 'android' => true, 'ios' => false, 'pwa' => true, 'desktop' => false ],
	] );
	update_option( 'carmilla_feature_toggles', [
		'builder.android' => true,
		'builder.pwa'     => true,
		'builder.ios'     => true,
	] );

	// 1. Subscriber denied
	wp_set_current_user( $sub_user->ID );
	$r_sub = CB_Builder_Panel::handle_action( [ 'builder_op' => 'pair', 'runnerOrigin' => 'fake://runner.local' ] );
	assert_047( false === $r_sub['ok'] && 'FORBIDDEN' === $r_sub['code'], 'Subscriber denied from Plugin Builder panel' );

	// 2. Admin pairs & saves brand on Twenty Twenty-Four without Carmilla Theme
	wp_set_current_user( $admin_id );
	$r_brand = CB_Builder_Panel::handle_action( [
		'builder_op'   => 'save_brand',
		'appName'      => 'Plugin Storefront App',
		'bundleId'     => 'com.carmilla.plugin',
		'primaryColor' => '#334455',
	] );
	assert_047( true === $r_brand['ok'] && 'BRAND_SAVED' === $r_brand['code'], 'Plugin Builder saves brand on Twenty Twenty-Four' );

	$r_pair = CB_Builder_Panel::handle_action( [
		'builder_op'   => 'pair',
		'runnerOrigin' => 'fake://runner.local',
	] );
	assert_047( true === $r_pair['ok'] && 'PAIRED' === $r_pair['code'], 'Plugin-only panel pairs with fake runner on Twenty Twenty-Four' );

	// 3. Unentitled ios target rejected with actionable error
	$r_ios = CB_Builder_Panel::handle_action( [
		'builder_op'     => 'submit_job',
		'target'         => 'ios',
		'idempotencyKey' => 'plugin-ios-denied',
	] );
	assert_047( false === $r_ios['ok'] && 'BUILDER_TARGET_NOT_ENTITLED' === $r_ios['code'] && '' !== $r_ios['message'], 'Unentitled ios target rejected with actionable message' );

	// 4. Entitled android target full lifecycle
	$r_and = CB_Builder_Panel::handle_action( [
		'builder_op'     => 'submit_job',
		'target'         => 'android',
		'idempotencyKey' => 'shared-coinstall-key-047',
	] );
	assert_047( true === $r_and['ok'] && 'QUEUED' === $r_and['data']['status'] && true === $r_and['data']['isMock'], 'Plugin panel submits entitled android job (mock)' );
	$job_id = $r_and['data']['jobId'];

	$r_cancel = CB_Builder_Panel::handle_action( [ 'builder_op' => 'cancel_job', 'jobId' => $job_id ] );
	assert_047( true === $r_cancel['ok'] && 'CANCELLED' === $r_cancel['data']['status'], 'Plugin panel cancels job' );

	$r_retry = CB_Builder_Panel::handle_action( [ 'builder_op' => 'retry_job', 'jobId' => $job_id ] );
	assert_047( true === $r_retry['ok'] && 'QUEUED' === $r_retry['data']['status'] && 2 === $r_retry['data']['attempt'], 'Plugin panel retries job' );

	$r_done = CB_Builder_Panel::handle_action( [ 'builder_op' => 'mock_complete', 'jobId' => $job_id ] );
	assert_047( true === $r_done['ok'] && 'SUCCEEDED' === $r_done['data']['status'], 'Plugin panel completes mock job' );

	$art = BuilderJobService::get_artifact_download( $job_id );
	assert_047( ! is_wp_error( $art ) && true === $art['isMock'] && false === $art['commercialReady'], 'Plugin panel job produces non-commercial mock artifact' );

	// 5. Render HTML on Twenty Twenty-Four
	ob_start();
	CB_Builder_Panel::render_panel();
	$html = (string) ob_get_clean();
	assert_047( false !== strpos( $html, 'اپ‌ساز مستقل افزونه کارمیلا' ) && false !== strpos( $html, $job_id ), 'Plugin Builder panel HTML renders on Twenty Twenty-Four' );

	// 6. Co-install shared project & no duplicate job/quota
	switch_theme( 'carmilla-theme' );
	require_once WP_CONTENT_DIR . '/themes/carmilla-theme/inc/builder-panel.php';
	$r_theme_dup = carmilla_theme_builder_handle_action( [
		'builder_op'     => 'submit_job',
		'target'         => 'android',
		'idempotencyKey' => 'shared-coinstall-key-047',
	] );
	assert_047( true === $r_theme_dup['ok'] && $job_id === $r_theme_dup['data']['jobId'] && true === $r_theme_dup['data']['idempotentReplay'], 'Co-install Theme & Plugin panels share single job for same idempotencyKey' );
	assert_047( 1 === count( BuilderJobService::list_jobs() ), 'Co-install creates zero duplicate jobs/quota' );
} finally {
	switch_theme( $orig_theme ?: 'carmilla-theme' );
	update_option( 'active_plugins', $orig_plugins );
	if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
	if ( null === $orig_toggles ) { delete_option( 'carmilla_feature_toggles' ); } else { update_option( 'carmilla_feature_toggles', $orig_toggles ); }
	if ( null === $orig_pairing ) { delete_option( BuilderPairingService::OPT_PAIRING_STATE ); } else { update_option( BuilderPairingService::OPT_PAIRING_STATE, $orig_pairing ); }
	if ( null === $orig_jobs ) { delete_option( BuilderJobService::OPT_JOBS ); } else { update_option( BuilderJobService::OPT_JOBS, $orig_jobs ); }
	if ( null === $orig_brand ) { delete_option( 'carmilla_builder_brand' ); } else { update_option( 'carmilla_builder_brand', $orig_brand ); }
}

echo "P04-WPPLUGIN-CODE-047: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
