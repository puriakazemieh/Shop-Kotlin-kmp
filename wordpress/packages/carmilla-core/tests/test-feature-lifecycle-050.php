<?php
/**
 * Real WordPress Behavioral Verification for P04-FEATURE-CODE-050:
 * Two-Gate Feature Lifecycle (Artifact Ceiling + Admin Toggle) across
 * Theme-only, Plugin-only, and Co-install without deleting data.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-feature-lifecycle-050.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Entitlement\FeatureLifecycleService;
use Carmilla\Core\Entitlement\FeatureToggleService;

$passed = 0;
$failed = 0;

function assert_050( bool $cond, string $msg ): void {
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
$orig_toggles = get_option( FeatureToggleService::FEATURES_OPTION, null );
$tmp_ceiling  = sys_get_temp_dir() . '/carmilla-ceiling-050.json';
$seeded_post  = 0;

try {
	$admin_users = get_users( [ 'role' => 'administrator', 'number' => 1 ] );
	$admin_id    = ! empty( $admin_users ) ? $admin_users[0]->ID : 1;
	wp_set_current_user( $admin_id );

	// License grants theme.base, plugin.base, content.core, academy.core, clinic.booking
	update_option( 'carmilla_license_claims', [
		'status'   => 'active',
		'site_url' => get_site_url(),
		'skus'     => [ 'sku_theme_base', 'sku_plugin_base', 'sku_academy', 'sku_clinic_booking' ],
	] );
	update_option( FeatureToggleService::FEATURES_OPTION, [
		'theme.base'          => true,
		'content.core'        => true,
		'academy.core'        => true,
		'clinic.consultation' => true,
	] );

	// 1. Artifact ceiling excludes academy.core -> cannot be enabled or accessed on any surface
	file_put_contents( $tmp_ceiling, wp_json_encode( [
		'contractVersion' => 1,
		'host'            => 'theme',
		'features'        => [ 'theme.base', 'content.core' ],
	] ) );
	foreach ( [ 'ui', 'route', 'api', 'write', 'job' ] as $surface ) {
		$res = FeatureLifecycleService::enforce_gate( 'academy.core', $surface, [ 'ceilingPath' => $tmp_ceiling ] );
		assert_050( is_wp_error( $res ) && 'FEATURE_NOT_IN_ARTIFACT' === $res->get_error_code(), "Ceiling excludes academy.core on $surface" );
	}

	// 2. Unreleased vertical (clinic.consultation) cannot bypass release gate
	$res_gate = FeatureLifecycleService::enforce_gate( 'clinic.consultation', 'api', [
		'matrixArgs' => [
			'entitlements'    => [ 'clinic.consultation' => true ],
			'release_catalog' => [ 'clinic.consultation' => false ],
		],
	] );
	assert_050( is_wp_error( $res_gate ) && 'RELEASE_GATE_RESTRICTED' === $res_gate->get_error_code(), 'Unreleased vertical blocked by release gate' );

	// 3. Artifact ceiling includes academy.core -> toggle ON allows all surfaces; toggle OFF denies all surfaces & preserves data
	file_put_contents( $tmp_ceiling, wp_json_encode( [
		'contractVersion' => 1,
		'host'            => 'theme',
		'features'        => [ 'theme.base', 'content.core', 'academy.core' ],
	] ) );
	$seeded_post = wp_insert_post( [
		'post_type'   => 'post',
		'post_status' => 'publish',
		'post_title'  => 'P04-050 Data Preservation Check',
	] );
	assert_050( $seeded_post > 0, 'Seeded post created' );

	$allow_all = true;
	foreach ( [ 'ui', 'route', 'api', 'write', 'job' ] as $surface ) {
		$r = FeatureLifecycleService::enforce_gate( 'academy.core', $surface, [ 'ceilingPath' => $tmp_ceiling ] );
		if ( true !== $r ) {
			$allow_all = false;
		}
	}
	assert_050( $allow_all, 'Toggle ON + ceiling allows academy.core across UI, route, API, write, and job' );

	// Toggle OFF
	update_option( FeatureToggleService::FEATURES_OPTION, [
		'theme.base'   => true,
		'content.core' => true,
		'academy.core' => false,
	] );
	$deny_all = true;
	foreach ( [ 'ui', 'route', 'api', 'write', 'job' ] as $surface ) {
		$r = FeatureLifecycleService::enforce_gate( 'academy.core', $surface, [ 'ceilingPath' => $tmp_ceiling ] );
		if ( ! is_wp_error( $r ) || 'FEATURE_DISABLED_BY_ADMIN' !== $r->get_error_code() ) {
			$deny_all = false;
		}
	}
	assert_050( $deny_all, 'Toggle OFF denies academy.core across UI, route, API, write, and job' );
	assert_050( 'publish' === get_post_status( $seeded_post ), 'Toggling feature OFF preserves existing site data' );

	// 4. Theme-only & Plugin-only parity via shared registry
	update_option( FeatureToggleService::FEATURES_OPTION, [
		'theme.base'   => true,
		'content.core' => true,
		'academy.core' => true,
	] );
	deactivate_plugins( 'carmilla-bridge/carmilla-bridge.php', true );
	assert_050( true === FeatureLifecycleService::enforce_gate( 'academy.core', 'api', [ 'ceilingPath' => $tmp_ceiling ] ), 'Theme-only enforces shared feature registry' );

	activate_plugin( 'carmilla-bridge/carmilla-bridge.php', '', false, true );
	switch_theme( 'twentytwentyfour' );
	assert_050( true === FeatureLifecycleService::enforce_gate( 'academy.core', 'api', [ 'ceilingPath' => $tmp_ceiling ] ), 'Plugin-only on TT4 enforces shared feature registry' );
} finally {
	@unlink( $tmp_ceiling );
	if ( $seeded_post > 0 ) {
		wp_delete_post( $seeded_post, true );
	}
	switch_theme( $orig_theme ?: 'carmilla-theme' );
	update_option( 'active_plugins', $orig_plugins );
	if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
	if ( null === $orig_toggles ) { delete_option( FeatureToggleService::FEATURES_OPTION ); } else { update_option( FeatureToggleService::FEATURES_OPTION, $orig_toggles ); }
}

echo "P04-FEATURE-CODE-050: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
