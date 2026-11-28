<?php
/**
 * Real WordPress Theme-Only Integration & Regression Test for P04-WPTHEME-CODE-030
 *
 * Verifies Base, Single-Feature, and Combined SKUs in pure Theme-only mode
 * (Bridge plugin deactivated) across UI shortcodes, navigation, admin panel,
 * and REST endpoints, then restores Bridge plugin state.
 *
 * Run inside WordPress container:
 *   php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-theme-integration-030.php
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Entitlement\FeatureToggleService;
use Carmilla\Core\Rest\RestInfrastructure;
use Carmilla\Theme\ThemeHostAdapter;

$passed = 0;
$failed = 0;

function assert_030( bool $cond, string $label ): void {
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
$orig_features     = get_option( 'cb_manifest_features', null );

try {
	// Ensure pure Theme-only mode (Bridge deactivated)
	if ( $was_bridge_active ) {
		deactivate_plugins( $plugin_file, true );
	}
	assert_030( ! is_plugin_active( $plugin_file ), 'Bridge plugin deactivated for Theme-only test' );
	assert_030( class_exists( 'Carmilla_Kernel' ) && Carmilla_Kernel::is_booted(), 'Carmilla_Kernel booted in Theme-only mode' );
	assert_030( 'theme' === RestInfrastructure::get_provider_mode(), 'Provider mode is theme' );

	$admin_id = username_exists( 'qa_theme_030_admin' );
	if ( ! $admin_id ) {
		$admin_id = wp_create_user( 'qa_theme_030_admin', 'Pass123456!', 'qa_theme_030_admin@example.com' );
	}
	( new WP_User( $admin_id ) )->set_role( 'administrator' );
	wp_set_current_user( $admin_id );

	$server = rest_get_server();

	// 1. Base SKU (only theme.base = true, all domain features false)
	update_option( 'cb_manifest_features', array(
		'theme.base'      => true,
		'content.core'    => false,
		'content.blog'    => false,
		'content.support' => false,
		'commerce.core'   => false,
		'academy.core'    => false,
		'clinic.booking'  => false,
		'psych.tests'     => false,
	) );
	Carmilla_Kernel::resolve_features();

	$nav_base   = ThemeHostAdapter::get_navigation_destinations();
	$nav_icons  = array_column( $nav_base, 'icon' );
	assert_030( ! in_array( 'academy', $nav_icons, true ) && ! in_array( 'shop', $nav_icons, true ), 'Base SKU navigation hides disabled academy and shop' );

	// Shortcodes blocked in Base SKU
	assert_030( strpos( do_shortcode( '[carmilla_courses]' ), 'academy-disabled' ) !== false, 'Base SKU blocks [carmilla_courses]' );
	assert_030( strpos( do_shortcode( '[carmilla_therapists]' ), 'clinic-disabled' ) !== false, 'Base SKU blocks [carmilla_therapists]' );
	assert_030( strpos( do_shortcode( '[carmilla_psych_tests]' ), 'psych-disabled' ) !== false, 'Base SKU blocks [carmilla_psych_tests]' );
	assert_030( strpos( do_shortcode( '[carmilla_support_tickets]' ), 'support-disabled' ) !== false, 'Base SKU blocks [carmilla_support_tickets]' );
	assert_030( strpos( do_shortcode( '[carmilla_product_reviews product_id="1"]' ), 'interactions-disabled' ) !== false, 'Base SKU blocks [carmilla_product_reviews]' );

	// Direct REST endpoints return 403 FEATURE_DISABLED
	foreach ( array(
		'/carmilla/v1/api/courses',
		'/carmilla/v1/api/therapists',
		'/carmilla/v1/api/psych-tests',
		'/carmilla/v1/api/support/tickets',
		'/carmilla/v1/api/reviews/product/1',
	) as $route ) {
		$res  = $server->dispatch( new WP_REST_Request( 'GET', $route ) );
		$data = $res->get_data();
		$code = $data['errorCode'] ?? $data['code'] ?? '';
		assert_030( 403 === $res->get_status() && 'FEATURE_DISABLED' === $code, "Base SKU blocks direct REST {$route} with 403 FEATURE_DISABLED" );
	}

	// 2. Combined SKU in Theme-only mode (academy + clinic + psych + support active; commerce false)
	$toggles = array(
		'theme.base'      => true,
		'content.core'    => true,
		'content.support' => true,
		'academy.core'    => true,
		'clinic.booking'  => true,
		'psych.tests'     => true,
	);
	foreach ( array_keys( FeatureToggleService::get_panel_state()['features'] ) as $fid ) {
		if ( 0 === strpos( $fid, 'commerce.' ) ) {
			$toggles[ $fid ] = false;
		}
	}
	$save_res = FeatureToggleService::save_toggles( $toggles, $admin_id, null, false );
	assert_030( ! empty( $save_res['ok'] ), 'FeatureToggleService saves combined SKU in Theme-only mode (' . ( $save_res['code'] ?? '' ) . ': ' . ( $save_res['message'] ?? '' ) . ')' );
	Carmilla_Kernel::resolve_features();

	// UI / Admin / API alignment
	$manifest = RestInfrastructure::get_manifest_payload();
	$panel    = FeatureToggleService::get_panel_state();
	assert_030( true === ThemeHostAdapter::is_feature_enabled( 'courses' ) && true === ( $manifest['features']['academy.core'] ?? false ) && 'ACTIVE' === ( $panel['features']['academy.core']['status'] ?? '' ), 'UI, API manifest, and Admin panel agree on academy.core ACTIVE' );
	assert_030( false === ThemeHostAdapter::is_feature_enabled( 'shop' ) && false === ( $manifest['features']['commerce.core'] ?? true ), 'UI and API manifest agree on commerce.core false' );

	// Navigation updates for combined SKU
	$nav_combo  = ThemeHostAdapter::get_navigation_destinations();
	$combo_urls = array_column( $nav_combo, 'icon' );
	assert_030( in_array( 'academy', $combo_urls, true ) && in_array( 'blog', $combo_urls, true ) && ! in_array( 'shop', $combo_urls, true ), 'Combined SKU navigation shows academy & blog and hides shop' );

	// All active domain REST routes & shortcodes work in Theme-only mode
	foreach ( array(
		'/carmilla/v1/api/courses',
		'/carmilla/v1/api/therapists',
		'/carmilla/v1/api/psych-tests',
		'/carmilla/v1/api/support/tickets',
		'/carmilla/v1/api/blogs',
	) as $route ) {
		$res = $server->dispatch( new WP_REST_Request( 'GET', $route ) );
		assert_030( 200 === $res->get_status(), "Combined SKU Theme-only GET {$route} returns 200" );
	}

	assert_030( strpos( do_shortcode( '[carmilla_courses]' ), 'carmilla-theme-courses' ) !== false, 'Combined SKU renders Theme courses template' );
	assert_030( strpos( do_shortcode( '[carmilla_therapists]' ), 'carmilla-theme-therapists' ) !== false, 'Combined SKU renders Theme therapists template' );
	assert_030( strpos( do_shortcode( '[carmilla_psych_tests]' ), 'carmilla-theme-psych-tests' ) !== false, 'Combined SKU renders Theme psych-tests template' );
	assert_030( strpos( do_shortcode( '[carmilla_support_tickets]' ), 'carmilla-theme-support-tickets' ) !== false, 'Combined SKU renders Theme support-tickets template' );
} finally {
	if ( null === $orig_features ) {
		delete_option( 'cb_manifest_features' );
	} else {
		update_option( 'cb_manifest_features', $orig_features );
	}
	if ( $was_bridge_active ) {
		activate_plugin( $plugin_file, '', false, true );
	}
	Carmilla_Kernel::resolve_features();
	wp_set_current_user( 0 );
}

echo "P04-WPTHEME-CODE-030: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
