<?php
/**
 * Real WordPress Behavioral Verification for P04-WORDPRESS-CODE-033A:
 * Shared App Builder Job Lifecycle, Idempotency, Cross-Site, Expiry & Mock Runner.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-builder-jobs-033a.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Builder\BuilderJobService;
use Carmilla\Core\Builder\BuilderPairingService;

$passed = 0;
$failed = 0;

function assert_033a( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

function dispatch_033a( string $method, string $route, array $body = [] ): WP_REST_Response {
	$req = new WP_REST_Request( $method, $route );
	if ( ! empty( $body ) ) {
		if ( 'GET' === $method ) {
			foreach ( $body as $k => $v ) {
				$req->set_param( $k, $v );
			}
		} else {
			$req->set_header( 'Content-Type', 'application/json' );
			$req->set_body( wp_json_encode( $body ) );
		}
	}
	return rest_do_request( $req );
}

// Save original state
$orig_theme   = get_option( 'stylesheet' );
$orig_plugins = get_option( 'active_plugins', [] );
$orig_site_id = get_option( BuilderPairingService::OPT_SITE_ID, null );
$orig_pairing = get_option( BuilderPairingService::OPT_PAIRING_STATE, null );
$orig_jobs    = get_option( BuilderJobService::OPT_JOBS, null );
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_toggles = get_option( 'carmilla_feature_toggles', null );

// Clean jobs & pairing for test
delete_option( BuilderJobService::OPT_JOBS );
delete_option( BuilderPairingService::OPT_PAIRING_STATE );

// Setup Admin + Subscriber
$admin_users = get_users( [ 'role' => 'administrator', 'number' => 1 ] );
$admin_id    = ! empty( $admin_users ) ? $admin_users[0]->ID : 1;

$sub_user = get_user_by( 'login', 'carmilla_test_sub_033a' );
if ( ! $sub_user ) {
	$sub_id = wp_create_user( 'carmilla_test_sub_033a', 'TestPass1234!', 'sub033a@example.test' );
	$sub_user = get_user_by( 'id', $sub_id );
}
$sub_user->set_role( 'subscriber' );

// Entitle android only (ios NOT entitled)
update_option( 'carmilla_license_claims', [
	'status'   => 'active',
	'site_url' => get_site_url(),
	'builders' => [ 'android' => true, 'ios' => false, 'pwa' => true, 'desktop' => false ],
] );
update_option( 'carmilla_feature_toggles', [
	'builder.android' => true,
	'builder.ios'     => true, // admin toggle alone must NOT grant unentitled ios
] );

// 1. Static safety check: no shell exec or signing keys in WP builder code
$job_svc_src  = file_get_contents( __DIR__ . '/../inc/Builder/BuilderJobService.php' );
$job_ctrl_src = file_get_contents( __DIR__ . '/../inc/Builder/BuilderJobRestController.php' );
$has_shell    = (bool) preg_match( '/\b(shell_exec|exec|proc_open|passthru|system)\s*\(/i', $job_svc_src . $job_ctrl_src );
assert_033a( ! $has_shell, 'No shell execution calls in BuilderJobService/Controller' );

// 2. Subscriber rejected with 403
wp_set_current_user( $sub_user->ID );
$r_sub = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs', [ 'target' => 'android' ] );
assert_033a( 403 === $r_sub->get_status(), 'Subscriber cannot submit build job (403)' );

// 3. Unpaired host cannot enqueue job
wp_set_current_user( $admin_id );
$r_unpaired = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs', [ 'target' => 'android' ] );
assert_033a( 409 === $r_unpaired->get_status() && 'BUILDER_NOT_PAIRED' === ( $r_unpaired->get_data()['errorCode'] ?? '' ), 'Unpaired host rejects job submission' );

// 4. Theme-only mode: pair + unentitled ios rejected + cross-panel idempotency
deactivate_plugins( 'carmilla-bridge/carmilla-bridge.php', true );
$r_pair_theme = dispatch_033a( 'POST', '/carmilla/v1/api/builder/pair', [ 'runnerOrigin' => 'fake://runner.local' ] );
assert_033a( 201 === $r_pair_theme->get_status(), 'Theme-only pairing succeeds' );
$site_id = $r_pair_theme->get_data()['siteId'];

$r_ios = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs', [ 'target' => 'ios', 'idempotencyKey' => 'key-ios-1' ] );
assert_033a( 403 === $r_ios->get_status() && 'BUILDER_TARGET_NOT_ENTITLED' === ( $r_ios->get_data()['errorCode'] ?? '' ), 'Unentitled iOS target rejected before enqueue' );

$r_sub1 = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs', [
	'target'         => 'android',
	'idempotencyKey' => 'same-key-two-panels',
	'sourcePanel'    => 'theme-panel',
] );
assert_033a( 201 === $r_sub1->get_status() && false === $r_sub1->get_data()['idempotentReplay'], 'First panel submit creates new QUEUED job' );
assert_033a( true === $r_sub1->get_data()['isMock'] && false === $r_sub1->get_data()['commercialReady'], 'Job explicitly marked as mock and non-commercial' );
$job_id = $r_sub1->get_data()['jobId'];

$r_sub2 = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs', [
	'target'         => 'android',
	'idempotencyKey' => 'same-key-two-panels',
	'sourcePanel'    => 'plugin-panel',
] );
assert_033a( 200 === $r_sub2->get_status() && true === $r_sub2->get_data()['idempotentReplay'] && $job_id === $r_sub2->get_data()['jobId'], 'Second panel with same idempotencyKey returns single existing job' );

$r_list = dispatch_033a( 'GET', '/carmilla/v1/api/builder/jobs' );
assert_033a( 1 === count( $r_list->get_data()['jobs'] ), 'Only 1 job exists in queue after duplicate panel submits' );

// 5. Cross-site rejection
$r_xsite = dispatch_033a( 'GET', '/carmilla/v1/api/builder/jobs/' . $job_id, [ 'siteId' => '00000000-0000-4000-8000-000000000000' ] );
assert_033a( 403 === $r_xsite->get_status() && 'CROSS_SITE_REJECTED' === ( $r_xsite->get_data()['errorCode'] ?? '' ), 'Cross-site job status rejected with 403' );

// 6. Cancel & Retry lifecycle
$r_cancel = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs/' . $job_id . '/cancel' );
assert_033a( 200 === $r_cancel->get_status() && 'CANCELLED' === $r_cancel->get_data()['status'], 'Cancel transitions QUEUED job to CANCELLED' );

$r_retry = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs/' . $job_id . '/retry' );
assert_033a( 200 === $r_retry->get_status() && 'QUEUED' === $r_retry->get_data()['status'] && 2 === $r_retry->get_data()['attempt'], 'Retry increments attempt to 2 and re-queues job' );

// 7. Mock complete & valid artifact download + cannot cancel SUCCEEDED
$r_done = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs/' . $job_id . '/mock-complete', [ 'outcome' => 'SUCCEEDED' ] );
assert_033a( 200 === $r_done->get_status() && 'SUCCEEDED' === $r_done->get_data()['status'] && ! empty( $r_done->get_data()['artifact']['artifactId'] ), 'Mock complete attaches mock artifact metadata' );

$r_art = dispatch_033a( 'GET', '/carmilla/v1/api/builder/jobs/' . $job_id . '/artifact' );
assert_033a( 200 === $r_art->get_status() && true === $r_art->get_data()['isMock'] && false === $r_art->get_data()['commercialReady'], 'Artifact download returns mock metadata while valid' );

$r_cancel_done = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs/' . $job_id . '/cancel' );
assert_033a( 409 === $r_cancel_done->get_status() && 'JOB_ALREADY_COMPLETED' === ( $r_cancel_done->get_data()['errorCode'] ?? '' ), 'Cannot cancel SUCCEEDED job' );

// 8. Expired artifact link rejected with 410
$r_expired_job = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs', [ 'target' => 'android', 'idempotencyKey' => 'expired-art-key' ] );
$exp_job_id    = $r_expired_job->get_data()['jobId'];
dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs/' . $exp_job_id . '/mock-complete', [ 'outcome' => 'SUCCEEDED', 'ttlSeconds' => -10 ] );
$r_exp_art = dispatch_033a( 'GET', '/carmilla/v1/api/builder/jobs/' . $exp_job_id . '/artifact' );
assert_033a( 410 === $r_exp_art->get_status() && 'ARTIFACT_LINK_EXPIRED' === ( $r_exp_art->get_data()['errorCode'] ?? '' ), 'Expired artifact link rejected with 410' );

// 9. Plugin-only mode on Twenty Twenty-Four
activate_plugin( 'carmilla-bridge/carmilla-bridge.php', '', false, true );
switch_theme( 'twentytwentyfour' );
$r_plugin_job = dispatch_033a( 'POST', '/carmilla/v1/api/builder/jobs', [
	'target'         => 'android',
	'idempotencyKey' => 'plugin-only-key',
	'sourcePanel'    => 'plugin-panel',
] );
assert_033a( 201 === $r_plugin_job->get_status() && 'plugin' === $r_plugin_job->get_data()['hostMode'], 'Plugin-only mode submits job with plugin provenance' );

// Restore original WP state
switch_theme( $orig_theme );
update_option( 'active_plugins', $orig_plugins );
if ( null === $orig_site_id ) { delete_option( BuilderPairingService::OPT_SITE_ID ); } else { update_option( BuilderPairingService::OPT_SITE_ID, $orig_site_id ); }
if ( null === $orig_pairing ) { delete_option( BuilderPairingService::OPT_PAIRING_STATE ); } else { update_option( BuilderPairingService::OPT_PAIRING_STATE, $orig_pairing ); }
if ( null === $orig_jobs ) { delete_option( BuilderJobService::OPT_JOBS ); } else { update_option( BuilderJobService::OPT_JOBS, $orig_jobs ); }
if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
if ( null === $orig_toggles ) { delete_option( 'carmilla_feature_toggles' ); } else { update_option( 'carmilla_feature_toggles', $orig_toggles ); }

echo "P04-WORDPRESS-CODE-033A: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
