<?php
/**
 * Focused verification for P07-SEED-CODE-004:
 * dry-run preview counts (create / update / skip / conflict) strictly match
 * real execution counts across initial create, idempotent skip, and checksum update,
 * while never mutating DB or import state during dry_run.
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$passed = 0;
$failed = 0;

function seed004_assert( bool $cond, string $label ): void {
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
$table = $wpdb->prefix . 'carmilla_seed_objects';
$opt_a = 'carmilla_test_seed004_opt_a';
$opt_b = 'carmilla_test_seed004_opt_b';
$manifest_file = sys_get_temp_dir() . '/carmilla-seed-dryrun-004-' . uniqid( '', true ) . '.json';

$orig_state  = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$orig_lock   = get_transient( 'carmilla_import_lock' );

$write_manifest = static function ( string $val_a ) use ( $manifest_file, $opt_a, $opt_b ): void {
	$manifest = [
		'version' => '1.0',
		'pack_id' => 'dryrun-pack-004',
		'chunks'  => [
			[
				'pack_id'      => 'dryrun-pack-004',
				'schema'       => 'wp_options',
				'feature'      => 'core',
				'dependencies' => [],
				'data'         => [ $opt_a => $val_a ],
			],
			[
				'pack_id'      => 'dryrun-pack-004',
				'schema'       => 'wp_options',
				'feature'      => 'core',
				'dependencies' => [],
				'data'         => [ $opt_b => 'stable' ],
			],
			[
				'pack_id'      => 'dryrun-pack-004',
				'schema'       => 'wp_options',
				'feature'      => 'absent_feature_004',
				'dependencies' => [ 'absent_feature_004' ],
				'data'         => [ 'carmilla_test_seed004_skip' => 'ignored' ],
			],
		],
	];
	file_put_contents( $manifest_file, wp_json_encode( $manifest ) );
};

$cleanup = static function () use ( $wpdb, $table, $manifest_file, $opt_a, $opt_b, $orig_state, $orig_cursor, $orig_lock ) {
	$wpdb->delete( $table, [ 'pack_id' => 'dryrun-pack-004' ] );
	delete_option( $opt_a );
	delete_option( $opt_b );
	delete_option( 'carmilla_test_seed004_skip' );
	delete_transient( 'carmilla_import_lock' );
	if ( null === $orig_state ) {
		delete_option( 'carmilla_import_state' );
	} else {
		update_option( 'carmilla_import_state', $orig_state );
	}
	if ( null === $orig_cursor ) {
		delete_option( 'carmilla_import_cursor' );
	} else {
		update_option( 'carmilla_import_cursor', $orig_cursor );
	}
	if ( $orig_lock ) {
		set_transient( 'carmilla_import_lock', $orig_lock, 300 );
	}
	if ( file_exists( $manifest_file ) ) {
		unlink( $manifest_file );
	}
};

try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );
	delete_transient( 'carmilla_import_lock' );
	delete_option( $opt_a );
	delete_option( $opt_b );

	// Scenario 1: Initial create (2 create, 1 skip, 0 update, 0 conflict)
	$write_manifest( 'v1' );
	$imp1 = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$preview1 = $imp1->process_import( true );
	seed004_assert(
		get_option( $opt_a ) === false
			&& get_option( 'carmilla_import_state' ) === false
			&& get_option( 'carmilla_import_cursor' ) === false
			&& get_transient( 'carmilla_import_lock' ) === false,
		'dry_run does not write options, state, cursor, or lock'
	);
	$real1 = $imp1->process_import( false );
	seed004_assert( $preview1 === $real1, 'Scenario 1: preview === real on initial create' );
	seed004_assert( $real1 === [ 'create' => 2, 'update' => 0, 'skip' => 1, 'conflict' => 0 ], 'Scenario 1: exact counts (2/0/1/0)' );

	// Scenario 2: Re-run idempotent skip (0 create, 0 update, 3 skip, 0 conflict)
	$imp2 = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$preview2 = $imp2->process_import( true );
	$real2 = $imp2->process_import( false );
	seed004_assert( $preview2 === $real2, 'Scenario 2: preview === real on idempotent re-run' );
	seed004_assert( $real2 === [ 'create' => 0, 'update' => 0, 'skip' => 3, 'conflict' => 0 ], 'Scenario 2: exact counts (0/0/3/0)' );

	// Scenario 3: Modified chunk checksum triggers update (0 create, 1 update, 2 skip, 0 conflict)
	$write_manifest( 'v2' );
	$imp3 = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$preview3 = $imp3->process_import( true );
	$real3 = $imp3->process_import( false );
	seed004_assert( $preview3 === $real3, 'Scenario 3: preview === real on checksum update' );
	seed004_assert( $real3 === [ 'create' => 0, 'update' => 1, 'skip' => 2, 'conflict' => 0 ], 'Scenario 3: exact counts (0/1/2/0)' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
