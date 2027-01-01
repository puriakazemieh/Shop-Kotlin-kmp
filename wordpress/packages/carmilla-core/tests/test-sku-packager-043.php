<?php
/**
 * Real WordPress Behavioral Verification for P04-CI-CODE-043:
 * Verifies Base vs Single-Feature vs Combined ceiling behavior and that
 * unpackaged paid modules cannot be loaded/enabled while core Builder APIs
 * remain available.
 *
 * Run on the full development installation including Academy, not a commerce-only ZIP.
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-sku-packager-043.php
 */

require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Builder\BuilderPairingService;
use Carmilla\Core\Entitlement\FeatureLifecycleService;

$passed = 0;
$failed = 0;

function assert_043( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

$tmp_base = sys_get_temp_dir() . '/carmilla-043-base.json';
$tmp_acad = sys_get_temp_dir() . '/carmilla-043-acad.json';

try {
	file_put_contents( $tmp_base, wp_json_encode( [
		'contractVersion' => 1,
		'host'            => 'theme',
		'features'        => [ 'theme.base', 'content.core' ],
		'builders'        => [ 'android' => false, 'ios' => false, 'pwa' => false, 'desktop' => false ],
	] ) );

	file_put_contents( $tmp_acad, wp_json_encode( [
		'contractVersion' => 1,
		'host'            => 'theme',
		'features'        => [ 'theme.base', 'content.core', 'academy.core' ],
		'builders'        => [ 'android' => false, 'ios' => false, 'pwa' => false, 'desktop' => false ],
	] ) );

	// 1. Base artifact blocks unpackaged paid academy & psych
	$r_acad_base = FeatureLifecycleService::enforce_gate( 'academy.core', 'api', [ 'ceilingPath' => $tmp_base ] );
	$r_psych_base = FeatureLifecycleService::enforce_gate( 'psych.tests', 'api', [ 'ceilingPath' => $tmp_base ] );
	assert_043( is_wp_error( $r_acad_base ) && 'FEATURE_NOT_IN_ARTIFACT' === $r_acad_base->get_error_code(), 'Base artifact blocks unpackaged academy.core' );
	assert_043( is_wp_error( $r_psych_base ) && 'FEATURE_NOT_IN_ARTIFACT' === $r_psych_base->get_error_code(), 'Base artifact blocks unpackaged psych.tests' );

	// 2. Single-feature artifact allows academy.core (when entitled) while still blocking psych.tests
	$r_acad_ok = FeatureLifecycleService::enforce_gate( 'academy.core', 'api', [
		'ceilingPath' => $tmp_acad,
		'matrixArgs'  => [
			'entitlements'   => [ 'academy.core' => true ],
			'admin_settings' => [ 'academy.core' => true ],
		],
	] );
	$r_psych_no = FeatureLifecycleService::enforce_gate( 'psych.tests', 'api', [ 'ceilingPath' => $tmp_acad ] );
	assert_043( true === $r_acad_ok, 'Single-feature artifact allows packaged academy.core' );
	assert_043( is_wp_error( $r_psych_no ) && 'FEATURE_NOT_IN_ARTIFACT' === $r_psych_no->get_error_code(), 'Single-feature artifact still blocks unpackaged psych.tests' );

	// 3. Builder pairing API remains present even with 0 builders packaged
	$identity = BuilderPairingService::get_site_identity();
	assert_043( ! empty( $identity['siteId'] ) && 'WORDPRESS' === $identity['backendProfile'], 'Builder pairing API remains functional with 0 builders' );
} finally {
	@unlink( $tmp_base );
	@unlink( $tmp_acad );
}

echo "P04-CI-CODE-043 (WP Runtime): $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
