<?php
/**
 * Real WordPress Behavioral Verification for P04-ENTITLEMENT-CODE-044:
 * SKU Package Upgrade, Wrong-Product/Site Rejection, Grace/Renew/Downgrade/Revoke
 * without data purge, and Co-Install Kernel Compatibility.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-sku-upgrade-044.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Builder\BuilderPairingService;
use Carmilla\Core\Catalog\CapabilityResolver;
use Carmilla\Core\Entitlement\EntitlementResolver;
use Carmilla\Core\Entitlement\SkuUpgradeAndUpdaterService;

$passed = 0;
$failed = 0;

function assert_044( bool $cond, string $msg ): void {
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
$orig_history = get_option( SkuUpgradeAndUpdaterService::OPT_UPGRADE_HISTORY, null );
$seeded_post  = 0;

try {
	$seeded_post = wp_insert_post( [
		'post_type'   => 'post',
		'post_status' => 'publish',
		'post_title'  => 'P04-044 Preserved Site Data',
	] );
	$site_id_before = (string) BuilderPairingService::get_site_identity()['siteId'];

	// 1. Base -> Booking upgrade preserves siteId and existing data
	$base_claims = [
		'status'     => 'active',
		'site_url'   => get_site_url(),
		'expires_at' => time() + 86400 * 30,
		'skus'       => [ 'sku_theme_base', 'sku_clinic_booking' ],
	];
	$up_res = SkuUpgradeAndUpdaterService::apply_package_upgrade( [
		'host'         => 'theme',
		'expectedHost' => 'theme',
		'version'      => '1.1.0',
		'updateType'   => 'upgrade',
		'features'     => [ 'theme.base', 'content.core', 'clinic.booking' ],
	], $base_claims );
	assert_044( is_array( $up_res ) && $site_id_before === $up_res['siteId'] && false === $up_res['dataPurged'], 'Base->Booking upgrade preserves siteId and zero data purge' );

	// 2. Wrong product package & foreign site rejected
	$wrong_pkg = SkuUpgradeAndUpdaterService::apply_package_upgrade( [
		'host'         => 'plugin',
		'expectedHost' => 'theme',
		'version'      => '1.1.0',
	], $base_claims );
	assert_044( is_wp_error( $wrong_pkg ) && 'WRONG_PRODUCT_PACKAGE' === $wrong_pkg->get_error_code(), 'Wrong product package rejected' );

	$foreign_site = SkuUpgradeAndUpdaterService::apply_package_upgrade( [
		'host'         => 'theme',
		'expectedHost' => 'theme',
		'version'      => '1.1.0',
	], array_merge( $base_claims, [ 'site_url' => 'https://other-site.example.com' ] ) );
	assert_044( is_wp_error( $foreign_site ) && 'SITE_BINDING_MISMATCH' === $foreign_site->get_error_code(), 'Foreign site license rejected' );

	// 3. Maintenance update cannot inject unpurchased modules or builder targets
	$sneaky_mod = SkuUpgradeAndUpdaterService::apply_package_upgrade( [
		'host'         => 'theme',
		'expectedHost' => 'theme',
		'version'      => '1.1.1',
		'updateType'   => 'maintenance',
		'features'     => [ 'theme.base', 'academy.core' ],
	], $base_claims );
	assert_044( is_wp_error( $sneaky_mod ) && 'UNENTITLED_MODULE_IN_UPDATE' === $sneaky_mod->get_error_code(), 'Maintenance update cannot inject unpurchased module' );

	$sneaky_builder = SkuUpgradeAndUpdaterService::apply_package_upgrade( [
		'host'         => 'theme',
		'expectedHost' => 'theme',
		'version'      => '1.1.1',
		'updateType'   => 'maintenance',
		'features'     => [ 'theme.base' ],
		'builders'     => [ 'ios' => true ],
	], $base_claims );
	assert_044( is_wp_error( $sneaky_builder ) && 'UNENTITLED_BUILDER_IN_UPDATE' === $sneaky_builder->get_error_code(), 'Maintenance update cannot inject unpurchased builder target' );

	// 4. Grace -> Renew -> Downgrade -> Revoke without purging data
	$g = SkuUpgradeAndUpdaterService::transition_lifecycle( 'grace', $base_claims );
	assert_044( 'grace_period' === $g['status'] && false === $g['dataPurged'], 'Grace period preserves data' );
	assert_044( EntitlementResolver::validate_license( get_option( 'carmilla_license_claims' ), true ), 'Grace period valid when allow_grace=true' );

	$rn = SkuUpgradeAndUpdaterService::transition_lifecycle( 'renew', $base_claims );
	assert_044( 'active' === $rn['status'] && false === $rn['dataPurged'], 'Renew restores active status' );

	$dg = SkuUpgradeAndUpdaterService::transition_lifecycle( 'downgrade', $base_claims );
	assert_044( 'downgraded' === $dg['status'] && ! in_array( 'sku_clinic_booking', $dg['skus'], true ) && false === $dg['dataPurged'], 'Downgrade removes paid SKU without purging data' );

	$rv = SkuUpgradeAndUpdaterService::transition_lifecycle( 'revoke', $base_claims );
	assert_044( 'revoked' === $rv['status'] && false === $rv['dataPurged'] && 'publish' === get_post_status( $seeded_post ), 'Revoke disables license without deleting site data' );

	// 5. Co-install kernel version compatibility
	$compat_ok = SkuUpgradeAndUpdaterService::check_coinstall_compatibility( '1.0.0', '1.2.0' );
	$compat_bad = SkuUpgradeAndUpdaterService::check_coinstall_compatibility( '1.0.0', '2.0.0' );
	assert_044( true === $compat_ok['compatible'], 'Compatible co-install kernel versions accepted' );
	assert_044( false === $compat_bad['compatible'] && 'KERNEL_VERSION_MISMATCH' === $compat_bad['code'], 'Incompatible co-install kernel major versions rejected' );
} finally {
	if ( $seeded_post > 0 ) {
		wp_delete_post( $seeded_post, true );
	}
	switch_theme( $orig_theme ?: 'carmilla-theme' );
	update_option( 'active_plugins', $orig_plugins );
	if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
	if ( null === $orig_history ) { delete_option( SkuUpgradeAndUpdaterService::OPT_UPGRADE_HISTORY ); } else { update_option( SkuUpgradeAndUpdaterService::OPT_UPGRADE_HISTORY, $orig_history ); }
}

echo "P04-ENTITLEMENT-CODE-044: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
