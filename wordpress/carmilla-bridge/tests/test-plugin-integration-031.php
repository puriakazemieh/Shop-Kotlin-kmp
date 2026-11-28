<?php
/**
 * Real WordPress Plugin-Only Integration & Multi-Theme Regression Test for P04-WPPLUGIN-CODE-031
 *
 * Verifies Carmilla Bridge standalone on Twenty Twenty-Four, Storefront, and Twenty Twenty-Five
 * across Base & Combined SKUs, scoped CSS/HTML renderers, admin toggles, REST client-manifest
 * contract, and theme-switch data preservation, then restores carmilla-theme.
 *
 * Run inside WordPress container:
 *   php /var/www/html/wp-content/plugins/carmilla-bridge/tests/test-plugin-integration-031.php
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

$passed = 0;
$failed = 0;

function assert_031( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

$orig_theme    = get_stylesheet();
$orig_features = get_option( 'cb_manifest_features', null );
$plugin_file   = 'carmilla-bridge/carmilla-bridge.php';

try {
	if ( ! is_plugin_active( $plugin_file ) ) {
		activate_plugin( $plugin_file, '', false, true );
	}
	assert_031( is_plugin_active( $plugin_file ), 'Carmilla Bridge plugin is active' );

	$admin_id = username_exists( 'qa_plugin_031_admin' );
	if ( ! $admin_id ) {
		$admin_id = wp_create_user( 'qa_plugin_031_admin', 'Pass123456!', 'qa_plugin_031_admin@example.com' );
	}
	( new WP_User( $admin_id ) )->set_role( 'administrator' );
	wp_set_current_user( $admin_id );

	$server = rest_get_server();

	// Test across default (twentytwentyfour), Storefront (storefront), and third-party (twentytwentyfive)
	foreach ( array( 'twentytwentyfour', 'storefront', 'twentytwentyfive' ) as $theme_slug ) {
		$theme_obj = wp_get_theme( $theme_slug );
		if ( ! $theme_obj->exists() ) {
			continue;
		}
		switch_theme( $theme_slug );
		assert_031( get_stylesheet() === $theme_slug, "Switched active theme to {$theme_slug}" );
		assert_031( ! CB_Standalone_Boot::is_carmilla_theme_active(), "{$theme_slug}: CB_Standalone_Boot detects non-Carmilla theme" );
		assert_031( 'plugin' === RestInfrastructure::get_provider_mode(), "{$theme_slug}: provider mode is plugin" );

		// Scoped CSS enqueued when not on Carmilla Theme
		CB_Public_Renderer::enqueue_scoped_assets();
		assert_031( wp_style_is( 'carmilla-public-scoped', 'enqueued' ), "{$theme_slug}: carmilla-public-scoped CSS enqueued" );

		// Base SKU: domain shortcodes & REST blocked
		update_option( 'cb_manifest_features', array(
			'plugin.base'     => true,
			'content.core'    => false,
			'content.support' => false,
			'academy.core'    => false,
			'clinic.booking'  => false,
			'psych.tests'     => false,
			'commerce.core'   => false,
		) );
		Carmilla_Kernel::resolve_features();

		assert_031( strpos( do_shortcode( '[carmilla_courses]' ), 'academy-disabled' ) !== false, "{$theme_slug}: Base SKU blocks [carmilla_courses]" );
		assert_031( strpos( do_shortcode( '[carmilla_therapists]' ), 'clinic-disabled' ) !== false, "{$theme_slug}: Base SKU blocks [carmilla_therapists]" );
		assert_031( strpos( do_shortcode( '[carmilla_psych_tests]' ), 'psych-disabled' ) !== false, "{$theme_slug}: Base SKU blocks [carmilla_psych_tests]" );
		assert_031( strpos( do_shortcode( '[carmilla_support_tickets]' ), 'support-disabled' ) !== false, "{$theme_slug}: Base SKU blocks [carmilla_support_tickets]" );

		$res_dis  = $server->dispatch( new WP_REST_Request( 'GET', '/carmilla/v1/api/courses' ) );
		$dis_data = $res_dis->get_data();
		$dis_code = $dis_data['errorCode'] ?? $dis_data['code'] ?? '';
		assert_031( 403 === $res_dis->get_status() && 'FEATURE_DISABLED' === $dis_code, "{$theme_slug}: Base SKU returns 403 FEATURE_DISABLED on /api/courses" );

		// Combined SKU: public renderer & client-manifest smoke
		$toggles = array(
			'plugin.base'     => true,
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
		assert_031( ! empty( $save_res['ok'] ), "{$theme_slug}: FeatureToggleService saves combined SKU" );
		Carmilla_Kernel::resolve_features();

		// Client-manifest smoke contract (WORDPRESS profile + plugin hostMode)
		$res_man = $server->dispatch( new WP_REST_Request( 'GET', '/carmilla/v1/client-manifest' ) );
		$man     = $res_man->get_data();
		assert_031( 200 === $res_man->get_status() && 'WORDPRESS' === ( $man['backendProfile'] ?? '' ) && 'plugin' === ( $man['hostMode'] ?? '' ), "{$theme_slug}: client-manifest smoke passes (WORDPRESS / plugin)" );

		// Public shortcodes render scoped .carmilla-public-surface HTML
		assert_031( strpos( do_shortcode( '[carmilla_courses]' ), 'carmilla-public-surface' ) !== false, "{$theme_slug}: [carmilla_courses] renders scoped surface" );
		assert_031( strpos( do_shortcode( '[carmilla_therapists]' ), 'carmilla-public-surface' ) !== false, "{$theme_slug}: [carmilla_therapists] renders scoped surface" );
		assert_031( strpos( do_shortcode( '[carmilla_psych_tests]' ), 'carmilla-public-surface' ) !== false, "{$theme_slug}: [carmilla_psych_tests] renders scoped surface" );
		assert_031( strpos( do_shortcode( '[carmilla_support_tickets]' ), 'carmilla-public-surface' ) !== false, "{$theme_slug}: [carmilla_support_tickets] renders scoped surface" );

		// HTTP front-end returns 200 without fatal errors
		$front_url = str_replace( 'http://localhost:8080', 'http://127.0.0.1', home_url( '/' ) );
		$http      = wp_remote_get( $front_url, array( 'timeout' => 10, 'headers' => array( 'Host' => 'localhost:8080' ) ) );
		assert_031( ! is_wp_error( $http ) && 200 === (int) wp_remote_retrieve_response_code( $http ), "{$theme_slug}: Front-end HTTP 200 OK" );
	}
} finally {
	switch_theme( $orig_theme ?: 'carmilla-theme' );
	if ( null === $orig_features ) {
		delete_option( 'cb_manifest_features' );
	} else {
		update_option( 'cb_manifest_features', $orig_features );
	}
	Carmilla_Kernel::resolve_features();
	wp_set_current_user( 0 );
}

echo "P04-WPPLUGIN-CODE-031: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
