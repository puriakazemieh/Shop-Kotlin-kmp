<?php
/**
 * Focused verification for P07-SEED-CODE-006:
 * - active lock prevents concurrent import
 * - mid-import interruption (~33%, 1 of 3 chunks) preserves cursor & state and releases lock
 * - resume completes remaining chunks and produces identical final state to a full run
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$passed = 0;
$failed = 0;

function seed006_assert( bool $cond, string $label ): void {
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
$opt_0 = 'carmilla_test_seed006_opt_0';
$opt_1 = 'carmilla_test_seed006_opt_1';
$opt_2 = 'carmilla_test_seed006_opt_2';
$manifest_file = sys_get_temp_dir() . '/carmilla-seed-resume-006-' . uniqid( '', true ) . '.json';

$manifest = [
	'version' => '1.0',
	'pack_id' => 'resume-pack-006',
	'chunks'  => [
		[
			'pack_id'      => 'resume-pack-006',
			'schema'       => 'wp_options',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [ $opt_0 => 'chunk_0' ],
		],
		[
			'pack_id'      => 'resume-pack-006',
			'schema'       => 'resume_fault_006',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [ 'opt' => $opt_1, 'val' => 'chunk_1' ],
		],
		[
			'pack_id'      => 'resume-pack-006',
			'schema'       => 'wp_options',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [ $opt_2 => 'chunk_2' ],
		],
	],
];
file_put_contents( $manifest_file, wp_json_encode( $manifest ) );

$orig_state  = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$orig_lock   = get_transient( 'carmilla_import_lock' );

$should_fail_chunk_1 = true;
$fault_hook = static function ( $data ) use ( &$should_fail_chunk_1 ) {
	if ( $should_fail_chunk_1 ) {
		throw new \RuntimeException( 'Simulated crash at 33%' );
	}
	if ( is_array( $data ) && ! empty( $data['opt'] ) ) {
		update_option( $data['opt'], $data['val'] );
	}
};
add_action( 'carmilla_import_chunk_resume_fault_006', $fault_hook, 10, 1 );

$cleanup = static function () use ( $wpdb, $table, $manifest_file, $opt_0, $opt_1, $opt_2, $fault_hook, $orig_state, $orig_cursor, $orig_lock ) {
	remove_action( 'carmilla_import_chunk_resume_fault_006', $fault_hook, 10 );
	$wpdb->delete( $table, [ 'pack_id' => 'resume-pack-006' ] );
	delete_option( $opt_0 );
	delete_option( $opt_1 );
	delete_option( $opt_2 );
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
	delete_option( $opt_0 );
	delete_option( $opt_1 );
	delete_option( $opt_2 );

	// 1. Concurrent lock rejection.
	set_transient( 'carmilla_import_lock', time(), 300 );
	$imp_locked = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$locked_res = $imp_locked->process_import( false );
	seed006_assert( is_wp_error( $locked_res ) && $locked_res->get_error_code() === 'import_locked', 'Active lock rejects concurrent import' );
	delete_transient( 'carmilla_import_lock' );

	// 2. Simulate crash at chunk 1 (~33%).
	$imp_crash = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$threw = false;
	try {
		$imp_crash->process_import( false );
	} catch ( \RuntimeException $e ) {
		$threw = ( strpos( $e->getMessage(), 'Simulated crash at 33%' ) !== false );
	}
	seed006_assert( $threw, 'Chunk 1 simulated interruption threw exception' );
	seed006_assert( get_transient( 'carmilla_import_lock' ) === false, 'Lock released cleanly by finally block after crash' );
	seed006_assert( (int) get_option( 'carmilla_import_cursor' ) === 1, 'Cursor persisted at 1 (chunk 0 completed)' );
	seed006_assert( get_option( $opt_0 ) === 'chunk_0' && get_option( $opt_1 ) === false && get_option( $opt_2 ) === false, 'Only chunk 0 persisted before interruption' );

	// 3. Resume import after clearing fault.
	$should_fail_chunk_1 = false;
	$imp_resume = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$resume_res = $imp_resume->process_import( false );
	seed006_assert(
		is_array( $resume_res ) && $resume_res['create'] === 2 && $resume_res['update'] === 0 && $resume_res['skip'] === 0 && $resume_res['conflict'] === 0,
		'Resume executed only remaining 2 chunks (cursor=1 -> 3)'
	);
	seed006_assert( get_option( 'carmilla_import_cursor' ) === false, 'Cursor cleared upon completion' );
	seed006_assert( get_transient( 'carmilla_import_lock' ) === false, 'Lock cleared upon completion' );
	seed006_assert(
		get_option( $opt_0 ) === 'chunk_0' && get_option( $opt_1 ) === 'chunk_1' && get_option( $opt_2 ) === 'chunk_2',
		'Final DB state matches uninterrupted full run'
	);

	// 4. Subsequent re-run skips all 3 chunks cleanly.
	$imp_after = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$after_res = $imp_after->process_import( false );
	seed006_assert( $after_res === [ 'create' => 0, 'update' => 0, 'skip' => 3, 'conflict' => 0 ], 'Post-resume re-run skips all 3 chunks' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
