<?php
/**
 * Real WordPress Behavioral Verification for P04-WPTHEME-CODE-046:
 * Independent App Builder Panel in Carmilla Theme (Theme-only, Bridge deactivated).
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/tests/test-theme-builder-panel-046.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once get_template_directory() . '/inc/builder-panel.php';

use Carmilla\Core\Builder\BuilderJobService;
use Carmilla\Core\Builder\BuilderPairingService;

$passed = 0;
$failed = 0;

function assert_046( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

$orig_plugins = get_option( 'active_plugins', [] );
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_toggles = get_option( 'carmilla_feature_toggles', null );
$orig_pairing = get_option( BuilderPairingService::OPT_PAIRING_STATE, null );
$orig_jobs    = get_option( BuilderJobService::OPT_JOBS, null );
$orig_brand   = get_option( 'carmilla_builder_brand', null );

try {
	// Deactivate Bridge: strict Theme-only mode
	deactivate_plugins( 'carmilla-bridge/carmilla-bridge.php', true );
	delete_option( BuilderPairingService::OPT_PAIRING_STATE );
	delete_option( BuilderJobService::OPT_JOBS );

	$admin_users = get_users( [ 'role' => 'administrator', 'number' => 1 ] );
	$admin_id    = ! empty( $admin_users ) ? $admin_users[0]->ID : 1;
	$sub_user    = get_user_by( 'login', 'carmilla_test_sub_046' );
	if ( ! $sub_user ) {
		$sub_id   = wp_create_user( 'carmilla_test_sub_046', 'TestPass1234!', 'sub046@example.test' );
		$sub_user = get_user_by( 'id', $sub_id );
	}
	$sub_user->set_role( 'subscriber' );

	// Theme-only entitlement: android + pwa entitled, ios + desktop NOT entitled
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
	$r_sub = carmilla_theme_builder_handle_action( [ 'builder_op' => 'pair', 'runnerOrigin' => 'fake://runner.local' ] );
	assert_046( false === $r_sub['ok'] && 'FORBIDDEN' === $r_sub['code'], 'Subscriber denied from Theme Builder panel' );

	// 2. Admin saves brand & pairs in Theme-only mode
	wp_set_current_user( $admin_id );
	$r_brand = carmilla_theme_builder_handle_action( [
		'builder_op'   => 'save_brand',
		'appName'      => 'Carmilla Theme Store',
		'bundleId'     => 'com.carmilla.theme',
		'primaryColor' => '#112233',
	] );
	assert_046( true === $r_brand['ok'] && 'BRAND_SAVED' === $r_brand['code'], 'Theme Builder saves brand config' );

	$r_pair = carmilla_theme_builder_handle_action( [
		'builder_op'   => 'pair',
		'runnerOrigin' => 'fake://runner.local',
	] );
	assert_046( true === $r_pair['ok'] && 'PAIRED' === $r_pair['code'], 'Theme-only panel pairs with fake runner without Bridge' );

	// 3. Unentitled ios target rejected
	$r_ios = carmilla_theme_builder_handle_action( [
		'builder_op'     => 'submit_job',
		'target'         => 'ios',
		'idempotencyKey' => 'theme-ios-denied',
	] );
	assert_046( false === $r_ios['ok'] && 'BUILDER_TARGET_NOT_ENTITLED' === $r_ios['code'], 'Unentitled ios target cannot be built from Theme panel' );

	// 4. Entitled android target full lifecycle: submit -> cancel -> retry -> mock_complete -> artifact
	$r_and = carmilla_theme_builder_handle_action( [
		'builder_op'     => 'submit_job',
		'target'         => 'android',
		'idempotencyKey' => 'theme-and-046',
	] );
	assert_046( true === $r_and['ok'] && 'QUEUED' === $r_and['data']['status'] && true === $r_and['data']['isMock'], 'Theme panel submits entitled android job (mock)' );
	$job_id = $r_and['data']['jobId'];

	$r_cancel = carmilla_theme_builder_handle_action( [ 'builder_op' => 'cancel_job', 'jobId' => $job_id ] );
	assert_046( true === $r_cancel['ok'] && 'CANCELLED' === $r_cancel['data']['status'], 'Theme panel cancels job' );

	$r_retry = carmilla_theme_builder_handle_action( [ 'builder_op' => 'retry_job', 'jobId' => $job_id ] );
	assert_046( true === $r_retry['ok'] && 'QUEUED' === $r_retry['data']['status'] && 2 === $r_retry['data']['attempt'], 'Theme panel retries job' );

	$r_done = carmilla_theme_builder_handle_action( [ 'builder_op' => 'mock_complete', 'jobId' => $job_id ] );
	assert_046( true === $r_done['ok'] && 'SUCCEEDED' === $r_done['data']['status'], 'Theme panel completes mock job' );

	$art = BuilderJobService::get_artifact_download( $job_id );
	assert_046( ! is_wp_error( $art ) && true === $art['isMock'] && false === $art['commercialReady'], 'Theme panel job produces non-commercial mock artifact' );

	// 5. Render panel HTML in Theme-only mode
	ob_start();
	carmilla_render_theme_builder_panel();
	$html = (string) ob_get_clean();
	assert_046( false !== strpos( $html, 'اپ‌ساز مستقل پوسته کارمیلا' ) && false !== strpos( $html, $job_id ), 'Theme Builder panel HTML renders in Theme-only mode with job table' );

	// 6. Revoke pairing
	$r_rev = carmilla_theme_builder_handle_action( [ 'builder_op' => 'revoke' ] );
	assert_046( true === $r_rev['ok'] && 'REVOKED' === $r_rev['code'], 'Theme Builder panel revokes pairing' );
} finally {
	update_option( 'active_plugins', $orig_plugins );
	if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
	if ( null === $orig_toggles ) { delete_option( 'carmilla_feature_toggles' ); } else { update_option( 'carmilla_feature_toggles', $orig_toggles ); }
	if ( null === $orig_pairing ) { delete_option( BuilderPairingService::OPT_PAIRING_STATE ); } else { update_option( BuilderPairingService::OPT_PAIRING_STATE, $orig_pairing ); }
	if ( null === $orig_jobs ) { delete_option( BuilderJobService::OPT_JOBS ); } else { update_option( BuilderJobService::OPT_JOBS, $orig_jobs ); }
	if ( null === $orig_brand ) { delete_option( 'carmilla_builder_brand' ); } else { update_option( 'carmilla_builder_brand', $orig_brand ); }
}

echo "P04-WPTHEME-CODE-046: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
