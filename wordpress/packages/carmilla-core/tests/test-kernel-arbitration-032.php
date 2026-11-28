<?php
/**
 * Real WordPress Verification for P04-WORDPRESS-CODE-032
 * Co-Install Bootstrap Arbitration & Kernel Compatibility Matrix.
 *
 * Run inside WordPress container:
 *   php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-kernel-arbitration-032.php
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

use Carmilla\Core\Lifecycle\KernelArbitrator;
use Carmilla\Core\Migration\SchemaRunner;

$passed = 0;
$failed = 0;

function assert_032( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

$orig_schema_ver = get_option( SchemaRunner::SCHEMA_VERSION_KEY, null );

try {
	// 1. Live co-install state has single canonical routes & zero duplicates
	$server = rest_get_server();
	$routes = $server->get_routes();
	assert_032( count( $routes['/carmilla/v1/client-manifest'] ?? array() ) === 1, 'Singular /client-manifest handler in co-install' );
	assert_032( count( $routes['/carmilla/v1/api/courses'] ?? array() ) === 1, 'Singular /api/courses handler in co-install' );
	assert_032( count( $routes['/carmilla/v1/api/therapists'] ?? array() ) === 1, 'Singular /api/therapists handler in co-install' );

	// 2. Deterministic order-independent authority selection:
	// Order A: theme first, plugin second
	KernelArbitrator::reset();
	KernelArbitrator::register_candidate( 'theme', '0.8.0', array( 'kernel_version' => '1.0.0', 'api_version' => 1 ) );
	KernelArbitrator::register_candidate( 'plugin', '1.0.0', array( 'kernel_version' => '1.0.0', 'api_version' => 1 ) );
	$auth_a = KernelArbitrator::get_selected_authority();

	// Order B: plugin first, theme second
	KernelArbitrator::reset();
	KernelArbitrator::register_candidate( 'plugin', '1.0.0', array( 'kernel_version' => '1.0.0', 'api_version' => 1 ) );
	KernelArbitrator::register_candidate( 'theme', '0.8.0', array( 'kernel_version' => '1.0.0', 'api_version' => 1 ) );
	$auth_b = KernelArbitrator::get_selected_authority();

	assert_032( 'plugin' === $auth_a && $auth_a === $auth_b, 'Authority selection is deterministic and order-independent (plugin === plugin)' );

	// 3. Higher compatible minor kernel version wins regardless of registration order
	KernelArbitrator::reset();
	KernelArbitrator::register_candidate( 'plugin', '1.0.0', array( 'kernel_version' => '1.0.0', 'api_version' => 1 ) );
	KernelArbitrator::register_candidate( 'theme', '0.9.0', array( 'kernel_version' => '1.2.0', 'api_version' => 1 ) );
	assert_032( 'theme' === KernelArbitrator::get_selected_authority(), 'Higher compatible minor kernel (1.2.0) wins over 1.0.0' );

	// 4. Incompatible major kernel version fails closed without booting
	KernelArbitrator::reset();
	$bad_major = KernelArbitrator::register_candidate( 'theme', '2.0.0', array( 'kernel_version' => '2.0.0', 'api_version' => 1 ) );
	assert_032( empty( $bad_major['compatible'] ) && 'INCOMPATIBLE_KERNEL_MAJOR' === ( $bad_major['code'] ?? '' ), 'Incompatible major kernel (2.0.0) fails closed' );
	assert_032( null === KernelArbitrator::get_selected_authority(), 'No authority selected when only incompatible candidate exists' );

	// 5. Incompatible API version fails closed
	KernelArbitrator::reset();
	$bad_api = KernelArbitrator::register_candidate( 'plugin', '1.5.0', array( 'kernel_version' => '1.0.0', 'api_version' => 2 ) );
	assert_032( empty( $bad_api['compatible'] ) && 'INCOMPATIBLE_API_VERSION' === ( $bad_api['code'] ?? '' ), 'Incompatible API version (2) fails closed' );

	// 6. DB schema ahead of candidate fails closed (prevents destructive downgrade)
	update_option( SchemaRunner::SCHEMA_VERSION_KEY, '2.0.0' );
	KernelArbitrator::reset();
	$bad_schema = KernelArbitrator::register_candidate( 'plugin', '1.0.0', array( 'kernel_version' => '1.0.0', 'api_version' => 1, 'schema_version' => '1.0.3' ) );
	assert_032( empty( $bad_schema['compatible'] ) && 'INCOMPATIBLE_SCHEMA_VERSION' === ( $bad_schema['code'] ?? '' ), 'DB schema ahead of candidate fails closed without downgrade' );

	// 7. Actionable admin notice rendered for mismatches
	ob_start();
	KernelArbitrator::render_admin_notices();
	$notice_html = (string) ob_get_clean();
	assert_032( strpos( $notice_html, 'INCOMPATIBLE_SCHEMA_VERSION' ) !== false && strpos( $notice_html, 'carmilla-arbitration-notice' ) !== false, 'Actionable admin notice rendered for incompatible mismatch' );
} finally {
	if ( null === $orig_schema_ver ) {
		delete_option( SchemaRunner::SCHEMA_VERSION_KEY );
	} else {
		update_option( SchemaRunner::SCHEMA_VERSION_KEY, $orig_schema_ver );
	}
	KernelArbitrator::reset();
	Carmilla_Kernel::boot( 'theme', defined( 'CARMILLA_THEME_VERSION' ) ? CARMILLA_THEME_VERSION : '0.8.0' );
	Carmilla_Kernel::boot( 'plugin', defined( 'CB_VERSION' ) ? CB_VERSION : '1.0.0' );
}

echo "P04-WORDPRESS-CODE-032: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
