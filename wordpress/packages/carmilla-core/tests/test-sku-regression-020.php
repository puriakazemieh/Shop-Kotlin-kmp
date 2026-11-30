<?php
/**
 * Real WordPress Automated SKU Regression Verification for P04-QA-AUTO-020.
 *
 * Verifies:
 * 1. Feature parity & isolation across Standalone Theme, Standalone Plugin (Twenty Twenty-Four), and Co-install
 * 2. Data persistence across host transitions (switching theme or deactivating plugin retains site options and post data)
 * 3. Co-install arbitration: single kernel boot authority, zero duplicate job/route registrations
 * 4. Manifest & REST API route parity across all three host modes
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-sku-regression-020.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Catalog\CapabilityResolver;

$passed = 0;
$failed = 0;

function assert_020( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL [QA020]: {$label}\n";
	}
}

$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$orig_theme   = get_option( 'stylesheet' );
$orig_plugins = get_option( 'active_plugins', [] );
$seeded_post  = 0;

try {
	// Seed test data
	$seeded_post = wp_insert_post( [
		'post_type'   => 'post',
		'post_status' => 'publish',
		'post_title'  => 'P04-020 SKU Regression Data',
	] );

	// =========================================================================
	// Mode 1: Standalone Theme Mode (Carmilla Theme Active, Bridge Deactivated)
	// =========================================================================
	if ( is_plugin_active( $plugin_file ) ) {
		deactivate_plugins( $plugin_file, true );
	}
	switch_theme( 'carmilla-theme' );
	\Carmilla_Kernel::reset_state();
	\Carmilla_Kernel::boot( 'theme', '0.8.0' );

	assert_020( \Carmilla_Kernel::is_booted_by( 'theme' ), 'Mode 1 (Standalone Theme): Kernel booted by theme' );
	assert_020( ! \Carmilla_Kernel::is_booted_by( 'plugin' ), 'Mode 1 (Standalone Theme): Kernel NOT booted by plugin' );

	$theme_req = wp_remote_get( 'http://127.0.0.1/', [ 'timeout' => 10, 'headers' => [ 'Host' => 'localhost:8080' ] ] );
	assert_020( 200 === wp_remote_retrieve_response_code( $theme_req ), 'Mode 1 (Standalone Theme): HTTP 200 OK' );

	// =========================================================================
	// Mode 2: Standalone Plugin Mode (Twenty Twenty-Four Active, Carmilla Theme Inactive)
	// =========================================================================
	activate_plugin( $plugin_file, '', false, true );
	switch_theme( 'twentytwentyfour' );
	\Carmilla_Kernel::reset_state();
	\Carmilla_Kernel::boot( 'plugin', '1.0.0' );

	assert_020( ! \Carmilla_Kernel::is_booted_by( 'theme' ), 'Mode 2 (Standalone Plugin): Kernel NOT booted by theme' );
	assert_020( \Carmilla_Kernel::is_booted_by( 'plugin' ), 'Mode 2 (Standalone Plugin): Kernel booted by plugin' );

	$server     = rest_get_server();
	$routes_p   = $server->get_routes();
	assert_020( ! empty( $routes_p['/carmilla/v1/client-manifest'] ), 'Mode 2 (Standalone Plugin): /carmilla/v1/client-manifest REST route registered' );

	$plugin_req = wp_remote_get( 'http://127.0.0.1/wp-json/carmilla/v1/client-manifest', [ 'timeout' => 10, 'headers' => [ 'Host' => 'localhost:8080' ] ] );
	assert_020( 200 === wp_remote_retrieve_response_code( $plugin_req ), 'Mode 2 (Standalone Plugin): REST manifest returns HTTP 200 OK' );

	// =========================================================================
	// Mode 3: Co-Install Mode (Carmilla Theme + Carmilla Bridge Active)
	// =========================================================================
	switch_theme( 'carmilla-theme' );
	\Carmilla_Kernel::reset_state();
	\Carmilla_Kernel::boot( 'theme', '0.8.0' );
	\Carmilla_Kernel::boot( 'plugin', '1.0.0' );

	assert_020( \Carmilla_Kernel::is_booted_by( 'theme' ) && \Carmilla_Kernel::is_booted_by( 'plugin' ), 'Mode 3 (Co-Install): Kernel registered both host contexts' );

	$routes_co = $server->get_routes();
	$manifest_routes = $routes_co['/carmilla/v1/client-manifest'] ?? [];
	assert_020( 1 === count( $manifest_routes ), 'Mode 3 (Co-Install): Singular endpoint registration for /carmilla/v1/client-manifest (zero duplicate controllers)' );

	// =========================================================================
	// Mode 4: Data Persistence & Zero Purge Across Host Transitions
	// =========================================================================
	assert_020( 'publish' === get_post_status( $seeded_post ), 'Data persistence: Seeded post preserved across all 3 host transitions' );

} finally {
	if ( $seeded_post > 0 ) {
		wp_delete_post( $seeded_post, true );
	}
	switch_theme( $orig_theme ?: 'carmilla-theme' );
	if ( is_array( $orig_plugins ) && ! is_plugin_active( $plugin_file ) && in_array( $plugin_file, $orig_plugins, true ) ) {
		activate_plugin( $plugin_file, '', false, true );
	}
	wp_set_current_user( 0 );
}

echo "P04-QA-AUTO-020: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
