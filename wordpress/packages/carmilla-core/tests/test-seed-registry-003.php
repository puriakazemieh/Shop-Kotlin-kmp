<?php
/**
 * Focused verification for P07-SEED-DATA-003:
 * - carmilla_seed_runs and carmilla_seed_objects tables exist via SchemaRunner
 * - required columns and indexes are present
 * - per-site table prefix ($wpdb->prefix) enforces multisite isolation
 * - SchemaRunner downgrade prevention works (fail-closed)
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$schema_runner = '/var/www/html/wp-content/plugins/carmilla-bridge/vendor/carmilla-core/inc/Migration/SchemaRunner.php';
if ( ! class_exists( '\Carmilla\Core\Migration\SchemaRunner' ) && file_exists( $schema_runner ) ) {
	require_once $schema_runner;
}

$passed = 0;
$failed = 0;

function seed003_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

global $wpdb;

seed003_assert( class_exists( '\Carmilla\Core\Migration\SchemaRunner' ), 'SchemaRunner class loaded from carmilla-core' );

$runs_table    = $wpdb->prefix . 'carmilla_seed_runs';
$objects_table = $wpdb->prefix . 'carmilla_seed_objects';

// Trigger clean migration check (noop if already at 1.0.3, migrates if below).
$mig = \Carmilla\Core\Migration\SchemaRunner::run_migrations( [ 'force_run' => true ] );
seed003_assert( ! empty( $mig['success'] ), 'SchemaRunner::run_migrations succeeds' );

// Verify tables exist with per-site prefix.
$runs_exists    = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $runs_table ) ) === $runs_table );
$objects_exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $objects_table ) ) === $objects_table );
seed003_assert( $runs_exists, "Table {$runs_table} exists (per-site prefix)" );
seed003_assert( $objects_exists, "Table {$objects_table} exists (per-site prefix)" );

// Verify required columns on carmilla_seed_runs.
$runs_cols = $wpdb->get_col( "DESCRIBE {$runs_table}", 0 );
seed003_assert(
	in_array( 'pack_id', $runs_cols, true ) && in_array( 'checksum', $runs_cols, true ) && in_array( 'run_date', $runs_cols, true ),
	'carmilla_seed_runs has pack_id, checksum, run_date columns'
);

// Verify required columns on carmilla_seed_objects.
$obj_cols = $wpdb->get_col( "DESCRIBE {$objects_table}", 0 );
seed003_assert(
	in_array( 'pack_id', $obj_cols, true ) && in_array( 'feature', $obj_cols, true ) && in_array( 'wp_entity_type', $obj_cols, true ) && in_array( 'wp_entity_id', $obj_cols, true ) && in_array( 'seed_entity_id', $obj_cols, true ) && in_array( 'created_at', $obj_cols, true ),
	'carmilla_seed_objects has pack_id, feature, wp_entity_type, wp_entity_id, seed_entity_id and created_at columns'
);

// Verify indexes on carmilla_seed_objects.
$obj_indexes = $wpdb->get_col( "SHOW INDEX FROM {$objects_table}", 2 );
seed003_assert(
	in_array( 'pack_feature', $obj_indexes, true ) && in_array( 'seed_entity', $obj_indexes, true ) && in_array( 'wp_entity_id', $obj_indexes, true ),
	'carmilla_seed_objects has pack_feature, seed_entity and wp_entity_id indexes'
);

// Verify downgrade rejection (fail-closed).
$downgrade = \Carmilla\Core\Migration\SchemaRunner::run_migrations( [
	'force_run'      => true,
	'target_version' => '1.0.0',
] );
seed003_assert(
	is_array( $downgrade ) && $downgrade['success'] === false && ( $downgrade['error'] ?? '' ) === 'incompatible_downgrade_rejected',
	'SchemaRunner rejects incompatible schema downgrade'
);

// Verify multisite isolation contract in SchemaRunner source (uses $wpdb->prefix, not $wpdb->base_prefix).
$rc     = new ReflectionClass( '\Carmilla\Core\Migration\SchemaRunner' );
$source = file_get_contents( $rc->getFileName() );
seed003_assert(
	strpos( $source, '$wpdb->prefix}carmilla_seed_runs' ) !== false
		&& strpos( $source, '$wpdb->prefix}carmilla_seed_objects' ) !== false
		&& strpos( $source, 'base_prefix' ) === false,
	'SchemaRunner uses per-site $wpdb->prefix (multisite isolation decision)'
);

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
