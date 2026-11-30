<?php
/**
 * Real WordPress Behavioral & Negative License / ZIP Package / Host Transition Verification
 * for P04-QA-AUTO-048.
 *
 * Verifies:
 * 1. Unpurchased/tampered/wrong-site/disabled license gating (fail closed)
 * 2. Purchased & enabled features across Standalone Theme, Standalone Plugin (Twenty Twenty-Four), and Co-install
 * 3. Grace period, renewal, downgrade, and revocation without data loss
 * 4. Builder target isolation: ios=false denied while android=true permitted; zero-builder data API consumption
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-negative-license-zip-048.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Builder\BuilderPairingService;
use Carmilla\Core\Catalog\CapabilityResolver;
use Carmilla\Core\Entitlement\EntitlementResolver;
use Carmilla\Core\Entitlement\SkuUpgradeAndUpdaterService;

$passed = 0;
$failed = 0;

function assert_048( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL [QA048]: {$label}\n";
	}
}

$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$orig_theme   = get_option( 'stylesheet' );
$orig_plugins = get_option( 'active_plugins', [] );
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_pairing = get_option( BuilderPairingService::OPT_PAIRING_STATE, null );

$seeded_post  = 0;

try {
	$site_url = get_site_url();

	// Seed test data
	$seeded_post = wp_insert_post( [
		'post_type'   => 'post',
		'post_status' => 'publish',
		'post_title'  => 'P04-048 Seeded Site Data',
	] );

	$admin_id = username_exists( 'qa048_admin' );
	if ( ! $admin_id ) {
		$admin_id = wp_create_user( 'qa048_admin', 'Pass123456!', 'qa048_admin@example.com' );
	}
	( new WP_User( $admin_id ) )->set_role( 'administrator' );
	wp_set_current_user( $admin_id );

	// =========================================================================
	// Module 1: License Gating — Unpurchased, Tampered, Wrong-Site & Disabled
	// =========================================================================

	// 1a. Unpurchased module gating
	$unpurchased_claims = [
		'status'     => 'active',
		'site_url'   => $site_url,
		'expires_at' => time() + 86400,
		'skus'       => [ 'sku_theme_base' ], // Does not include commerce or academy
	];
	$unpurchased_matrix = CapabilityResolver::resolve_matrix( [
		'entitlements'   => $unpurchased_claims,
		'admin_settings' => [ 'commerce.core' => true ],
	] );
	assert_048( false === $unpurchased_matrix['features']['commerce.core']['is_active'], 'Unpurchased commerce.core is inactive even if admin toggle is on' );
	assert_048( CapabilityResolver::STATUS_NOT_ENTITLED === $unpurchased_matrix['features']['commerce.core']['status'], 'Unpurchased feature returns NOT_ENTITLED' );

	// 1b. Tampered / invalid signature claim
	$tampered_claims = [
		'status'     => 'active',
		'site_url'   => $site_url,
		'expires_at' => time() + 86400,
		'skus'       => [ 'sku_theme_base' ],
		'tampered'   => true,
		'signature'  => 'invalid_tampered_signature_string',
	];
	assert_048( false === EntitlementResolver::validate_license( $tampered_claims ), 'Tampered license signature rejected (fail closed)' );

	// 1c. Wrong site URL claim
	$foreign_claims = [
		'status'     => 'active',
		'site_url'   => 'https://unauthorized-domain.com',
		'expires_at' => time() + 86400,
		'skus'       => [ 'sku_theme_base', 'sku_commerce' ],
	];
	assert_048( false === EntitlementResolver::validate_license( $foreign_claims ), 'Wrong-site license rejected (fail closed)' );

	// 1d. Disabled by admin toggle
	$valid_claims = [
		'status'     => 'active',
		'site_url'   => $site_url,
		'expires_at' => time() + 86400,
		'skus'       => [ 'sku_theme_base', 'sku_clinic_booking' ],
	];
	$disabled_matrix = CapabilityResolver::resolve_matrix( [
		'entitlements'   => $valid_claims,
		'admin_settings' => [ 'clinic.booking' => false ],
	] );
	assert_048( false === $disabled_matrix['features']['clinic.booking']['is_active'], 'Purchased feature is inactive when disabled by admin' );
	assert_048( CapabilityResolver::STATUS_DISABLED_BY_ADMIN === $disabled_matrix['features']['clinic.booking']['status'], 'Disabled feature returns DISABLED_BY_ADMIN' );

	// =========================================================================
	// Module 2: Purchased & Enabled Features Across Both Hosts
	// =========================================================================

	// 2a. Purchased & enabled feature on Theme-only
	if ( is_plugin_active( $plugin_file ) ) {
		deactivate_plugins( $plugin_file, true );
	}
	switch_theme( 'carmilla-theme' );
	\Carmilla_Kernel::reset_state();
	\Carmilla_Kernel::boot( 'theme', '0.8.0' );

	update_option( 'carmilla_license_claims', $valid_claims );
	\Carmilla_Kernel::resolve_features();
	assert_048( carmilla_feature_enabled( 'clinic.booking' ) === true, 'Purchased clinic.booking active in Standalone Theme host' );

	// 2b. Purchased & enabled feature on Plugin-only (Twenty Twenty-Four)
	activate_plugin( $plugin_file, '', false, true );
	switch_theme( 'twentytwentyfour' );
	\Carmilla_Kernel::reset_state();
	\Carmilla_Kernel::boot( 'plugin', '1.0.0' );

	\Carmilla_Kernel::resolve_features();
	assert_048( carmilla_feature_enabled( 'clinic.booking' ) === true, 'Purchased clinic.booking active in Standalone Plugin host on Twenty Twenty-Four' );

	// 2c. Co-install mode
	switch_theme( 'carmilla-theme' );
	\Carmilla_Kernel::reset_state();
	\Carmilla_Kernel::boot( 'theme', '0.8.0' );
	\Carmilla_Kernel::boot( 'plugin', '1.0.0' );

	\Carmilla_Kernel::resolve_features();
	assert_048( carmilla_feature_enabled( 'clinic.booking' ) === true, 'Purchased clinic.booking active in Co-install mode' );

	// =========================================================================
	// Module 3: Offline Grace Period, Renewal, Downgrade & Revocation
	// =========================================================================

	$expired_claims = array_merge( $valid_claims, [ 'expires_at' => time() - 3 * 86400 ] ); // Expired 3 days ago

	// Strict mode rejects expired
	assert_048( false === EntitlementResolver::validate_license( $expired_claims, false ), 'Expired license rejected in strict mode' );

	// 14-day offline grace mode accepts expired
	assert_048( true === EntitlementResolver::validate_license( $expired_claims, true ), 'Expired license within 14 days accepted in offline grace mode' );

	// Transition to grace period
	$g = SkuUpgradeAndUpdaterService::transition_lifecycle( 'grace', $valid_claims );
	assert_048( 'grace_period' === $g['status'] && false === $g['dataPurged'], 'Grace period status recorded without purging site data' );

	// Transition to renew
	$rn = SkuUpgradeAndUpdaterService::transition_lifecycle( 'renew', $valid_claims );
	assert_048( 'active' === $rn['status'] && false === $rn['dataPurged'], 'Renew restores active status without data purge' );

	// Transition to downgrade
	$dg = SkuUpgradeAndUpdaterService::transition_lifecycle( 'downgrade', $valid_claims );
	assert_048( 'downgraded' === $dg['status'] && false === $dg['dataPurged'], 'Downgrade status recorded without data purge' );

	// Transition to revoke
	$rv = SkuUpgradeAndUpdaterService::transition_lifecycle( 'revoke', $valid_claims );
	assert_048( 'revoked' === $rv['status'] && false === $rv['dataPurged'], 'Revocation disables license without deleting site data' );

	// Verify post remains intact in MariaDB
	assert_048( 'publish' === get_post_status( $seeded_post ), 'Seeded site data post preserved after lifecycle transitions' );

	// =========================================================================
	// Module 4: Builder Target Isolation — ios=false vs android=true & Zero Builders
	// =========================================================================

	// 4a. Entitlement with android=true, ios=false
	$builder_claims = [
		'status'   => 'active',
		'site_url' => $site_url,
		'builders' => [ 'android' => true, 'ios' => false, 'pwa' => true, 'desktop' => false ],
	];
	update_option( 'carmilla_license_claims', $builder_claims );

	assert_048( true === BuilderPairingService::is_builder_target_allowed( 'android' ), 'Entitled android builder target allowed' );
	assert_048( false === BuilderPairingService::is_builder_target_allowed( 'ios' ), 'Unentitled ios builder target denied' );

	// Pairing attempt for unentitled ios target rejected
	$server  = rest_get_server();
	$req_ios = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/pair' );
	$req_ios->set_header( 'content-type', 'application/json' );
	$req_ios->set_body( wp_json_encode( [ 'runnerOrigin' => 'fake://runner.local', 'target' => 'ios' ] ) );
	$res_ios = $server->dispatch( $req_ios );
	assert_048( 403 === $res_ios->get_status(), 'Pairing unentitled ios builder target returns HTTP 403' );
	assert_048( 'TARGET_NOT_ENTITLED' === ( $res_ios->get_data()['errorCode'] ?? '' ), 'Error code is TARGET_NOT_ENTITLED' );

	// Pairing attempt for entitled android target permitted
	$req_and = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/pair' );
	$req_and->set_header( 'content-type', 'application/json' );
	$req_and->set_body( wp_json_encode( [ 'runnerOrigin' => 'fake://runner.local', 'target' => 'android' ] ) );
	$res_and = $server->dispatch( $req_and );
	assert_048( 201 === $res_and->get_status(), 'Pairing entitled android builder target returns HTTP 201 Created' );

	// 4b. Zero builders entitled — previously built clients still consume data API
	$zero_builder_claims = [
		'status'     => 'active',
		'site_url'   => $site_url,
		'expires_at' => time() + 86400,
		'skus'       => [ 'sku_theme_base', 'sku_plugin_base' ],
		'builders'   => [ 'android' => false, 'ios' => false, 'pwa' => false, 'desktop' => false ],
	];
	update_option( 'carmilla_license_claims', $zero_builder_claims );

	$req_manifest = new WP_REST_Request( 'GET', '/carmilla/v1/client-manifest' );
	$res_manifest = $server->dispatch( $req_manifest );
	assert_048( 200 === $res_manifest->get_status(), 'Zero builders: client-manifest API returns HTTP 200 OK' );
	$mdata = $res_manifest->get_data();
	assert_048( ! empty( $mdata['features'] ), 'Zero builders: client-manifest API contains features map for existing clients' );

} finally {
	if ( $seeded_post > 0 ) {
		wp_delete_post( $seeded_post, true );
	}
	switch_theme( $orig_theme ?: 'carmilla-theme' );
	if ( is_array( $orig_plugins ) && ! is_plugin_active( $plugin_file ) && in_array( $plugin_file, $orig_plugins, true ) ) {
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
	wp_set_current_user( 0 );
}

echo "P04-QA-AUTO-048: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
