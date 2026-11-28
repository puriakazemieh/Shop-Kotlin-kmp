<?php
/**
 * Real WordPress Verification for P04-WORDPRESS-DATA-042
 * Existing Data Adoption, Host Authority Transitions & Migration Recovery.
 *
 * Verifies:
 *   1. Theme -> Co-install -> Plugin -> Co-install -> Theme transitions preserve
 *      exact domain entity IDs, counts, and SHA-256 checksum (zero duplication).
 *   2. Explicit license transfer validates site binding (rejects foreign site).
 *   3. Incompatible schema downgrade is rejected fail-closed without writes.
 *   4. Interruption & resumable migration recovery completes cleanly without duplicates.
 *   5. Deactivating last active host (`halted_no_active_host`) preserves all data.
 *
 * Run inside WordPress container:
 *   php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-host-adoption-042.php
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Catalog\EntitlementClaims;
use Carmilla\Core\Lifecycle\HostAdoptionService;
use Carmilla\Core\Lifecycle\LifecycleManager;
use Carmilla\Core\Migration\SchemaRunner;

$passed = 0;
$failed = 0;

function assert_042( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

$plugin_file       = 'carmilla-bridge/carmilla-bridge.php';
$orig_theme        = get_stylesheet();
$was_bridge_active = is_plugin_active( $plugin_file );
$orig_features     = get_option( 'cb_manifest_features', null );
$orig_claims       = get_option( 'carmilla_license_claims', null );
$orig_adoption     = get_option( HostAdoptionService::OPT_ADOPTION_STATE, null );
$orig_history      = get_option( HostAdoptionService::OPT_AUTHORITY_HISTORY, null );
$orig_lifecycle    = get_option( 'carmilla_lifecycle_status', null );

$created_posts = array();

try {
	// 1. Seed synthetic domain records
	$course_id = wp_insert_post( array(
		'post_type'   => 'cb_course',
		'post_status' => 'publish',
		'post_title'  => 'دوره آزمایشی مهاجرت ۰۴۲',
	) );
	$therapist_id = wp_insert_post( array(
		'post_type'   => 'cb_therapist',
		'post_status' => 'publish',
		'post_title'  => 'درمانگر آزمایشی مهاجرت ۰۴۲',
	) );
	$created_posts[] = $course_id;
	$created_posts[] = $therapist_id;

	$baseline = HostAdoptionService::compute_domain_snapshot();
	assert_042( $baseline['counts']['cb_course'] >= 1 && $baseline['counts']['cb_therapist'] >= 1, 'Synthetic domain fixtures seeded' );

	// 2. Theme -> Co-install -> Plugin -> Co-install -> Theme without ID/count/checksum change
	// Start in Theme-only
	if ( is_plugin_active( $plugin_file ) ) {
		deactivate_plugins( $plugin_file, true );
	}
	switch_theme( 'carmilla-theme' );
	$a1 = HostAdoptionService::adopt_existing_site_state( 'theme' );
	assert_042( ! empty( $a1['ok'] ) && 'theme' === ( $a1['state']['active_host'] ?? '' ), 'Theme-only adoption succeeds' );

	// Theme -> Co-install
	activate_plugin( $plugin_file, '', false, true );
	$t1 = HostAdoptionService::transfer_host_authority( 'theme', 'co-install' );
	$s1 = HostAdoptionService::compute_domain_snapshot();
	assert_042( ! empty( $t1['ok'] ) && $s1['checksum'] === $baseline['checksum'], 'Theme -> Co-install preserves exact ID/count/checksum' );

	// Co-install -> Plugin-only (switch away from Carmilla Theme to Twenty Twenty-Four)
	switch_theme( 'twentytwentyfour' );
	$t2 = HostAdoptionService::transfer_host_authority( 'co-install', 'plugin' );
	$s2 = HostAdoptionService::compute_domain_snapshot();
	assert_042( ! empty( $t2['ok'] ) && $s2['checksum'] === $baseline['checksum'], 'Co-install -> Plugin-only preserves exact ID/count/checksum' );

	// Plugin-only -> Co-install -> Theme-only
	switch_theme( 'carmilla-theme' );
	$t3 = HostAdoptionService::transfer_host_authority( 'plugin', 'co-install' );
	deactivate_plugins( $plugin_file, true );
	$t4 = HostAdoptionService::transfer_host_authority( 'co-install', 'theme' );
	$s3 = HostAdoptionService::compute_domain_snapshot();
	assert_042( ! empty( $t3['ok'] ) && ! empty( $t4['ok'] ) && $s3['checksum'] === $baseline['checksum'], 'Plugin-only -> Co-install -> Theme-only preserves exact ID/count/checksum' );

	// 3. Explicit license transfer validation (foreign domain rejected, matching domain accepted)
	$foreign_claims             = EntitlementClaims::get_fully_unlocked_fixture();
	$foreign_claims['site_url'] = 'https://foreign.example.invalid';
	$bad_tx                     = HostAdoptionService::transfer_host_authority( 'theme', 'plugin', $foreign_claims );
	assert_042( empty( $bad_tx['ok'] ) && 'INVALID_LICENSE_TRANSFER' === ( $bad_tx['code'] ?? '' ), 'Foreign-domain license transfer rejected fail-closed' );

	$valid_claims             = EntitlementClaims::get_fully_unlocked_fixture();
	$valid_claims['site_url'] = get_site_url();
	$good_tx                  = HostAdoptionService::transfer_host_authority( 'theme', 'co-install', $valid_claims );
	assert_042( ! empty( $good_tx['ok'] ), 'Valid site-bound license transfer accepted' );

	// 4. Schema downgrade rejection (fail-closed, no writes)
	$downgrade = HostAdoptionService::adopt_existing_site_state( 'theme', array( 'schema_target_version' => '0.9.0' ) );
	assert_042( empty( $downgrade['ok'] ) && 'INCOMPATIBLE_SCHEMA_DOWNGRADE' === ( $downgrade['code'] ?? '' ), 'Incompatible schema downgrade rejected fail-closed' );

	// 5. Resumable migration recovery (simulate mid-migration fault & resume)
	global $wpdb;
	$synth_table = $wpdb->prefix . 'carmilla_synthetic_test';
	SchemaRunner::run_migrations( array( 'force_run' => true ) );
	SchemaRunner::clear_persisted_checkpoints();
	update_option( SchemaRunner::SCHEMA_VERSION_KEY, '1.0.2' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $synth_table ) ) ) {
		$wpdb->query( "DELETE FROM `{$synth_table}` WHERE item_key = 'synthetic_beta'" );
	}
	SchemaRunner::set_fault_injector( true );
	SchemaRunner::reset_checkpoints();
	$failed_mig = SchemaRunner::run_migrations( array( 'force_run' => true ) );
	assert_042( empty( $failed_mig['success'] ) && 'failed' === ( $failed_mig['status'] ?? '' ), 'Mid-migration fault halts migration safely' );

	SchemaRunner::set_fault_injector( null );
	SchemaRunner::reset_checkpoints();
	$resumed_mig = SchemaRunner::run_migrations( array( 'force_run' => true ) );
	$row_count   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$synth_table}`" );
	assert_042( ! empty( $resumed_mig['success'] ) && 2 === $row_count, 'Resumable migration recovery completes with exactly 2 rows (zero duplicates)' );

	// 6. Deactivating last active host halts services (`halted_no_active_host`) while preserving data
	LifecycleManager::reset_memory_checkpoints();
	LifecycleManager::handle_deactivation( false );
	$s4 = HostAdoptionService::compute_domain_snapshot();
	assert_042( 'halted_no_active_host' === get_option( 'carmilla_lifecycle_status' ) && $s4['checksum'] === $baseline['checksum'], 'Deactivating last host marks halted_no_active_host and preserves all domain data' );
} finally {
	SchemaRunner::set_fault_injector( null );
	SchemaRunner::reset_checkpoints();
	LifecycleManager::reset_memory_checkpoints();

	foreach ( $created_posts as $pid ) {
		if ( $pid > 0 ) {
			wp_delete_post( $pid, true );
		}
	}

	switch_theme( $orig_theme ?: 'carmilla-theme' );
	if ( $was_bridge_active && ! is_plugin_active( $plugin_file ) ) {
		activate_plugin( $plugin_file, '', false, true );
	}

	if ( null === $orig_features ) {
		delete_option( 'cb_manifest_features' );
	} else {
		update_option( 'cb_manifest_features', $orig_features );
	}
	if ( null === $orig_claims ) {
		delete_option( 'carmilla_license_claims' );
	} else {
		update_option( 'carmilla_license_claims', $orig_claims );
	}
	if ( null === $orig_adoption ) {
		delete_option( HostAdoptionService::OPT_ADOPTION_STATE );
	} else {
		update_option( HostAdoptionService::OPT_ADOPTION_STATE, $orig_adoption );
	}
	if ( null === $orig_history ) {
		delete_option( HostAdoptionService::OPT_AUTHORITY_HISTORY );
	} else {
		update_option( HostAdoptionService::OPT_AUTHORITY_HISTORY, $orig_history );
	}
	if ( null === $orig_lifecycle ) {
		delete_option( 'carmilla_lifecycle_status' );
	} else {
		update_option( 'carmilla_lifecycle_status', $orig_lifecycle );
	}
	Carmilla_Kernel::resolve_features();
}

echo "P04-WORDPRESS-DATA-042: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
