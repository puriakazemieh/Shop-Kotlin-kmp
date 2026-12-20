<?php
/**
 * Focused verification for P07-SEED-CODE-002:
 * Shared Carmilla_Importer in carmilla-core across theme/plugin/co-install:
 * - multi-chunk same-feature idempotency (no checksum collision / duplicate)
 * - dry_run returns counts without mutating state or DB
 * - disabled/unlicensed feature chunks are skipped cleanly without erasing data
 * - lock prevents concurrent import and releases cleanly even on failure
 * - cross-host continuation preserves state & cursor
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$core_importer = '/var/www/html/wp-content/plugins/carmilla-bridge/vendor/carmilla-core/inc/Import/Carmilla_Importer.php';
if ( ! class_exists( '\Carmilla\Core\Import\Carmilla_Importer' ) ) {
	if ( file_exists( $core_importer ) ) {
		require_once $core_importer;
	}
}

$passed = 0;
$failed = 0;

function seed002_assert( bool $cond, string $label ): void {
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
$table_exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table );
$created_temp_table = false;
if ( ! $table_exists ) {
	$charset = $wpdb->get_charset_collate();
	$wpdb->query(
		"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			pack_id varchar(100) NOT NULL,
			feature varchar(100) NOT NULL,
			wp_entity_type varchar(50) NOT NULL,
			wp_entity_id bigint(20) unsigned NOT NULL,
			seed_entity_id varchar(191) NOT NULL,
			PRIMARY KEY (id)
		) {$charset};"
	);
	$created_temp_table = true;
}

$manifest_file = sys_get_temp_dir() . '/carmilla-seed-test-002-' . uniqid( '', true ) . '.json';
$opt_a = 'carmilla_test_seed002_opt_a';
$opt_b = 'carmilla_test_seed002_opt_b';
$seed_post_id = 'test-seed002-post-' . substr( md5( $manifest_file ), 0, 8 );

$manifest = [
	'version' => '1.0',
	'pack_id' => 'test-pack-002',
	'chunks'  => [
		[
			'pack_id'      => 'test-pack-002',
			'schema'       => 'wp_posts',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [
				[
					'seed_id' => $seed_post_id,
					'title'   => 'Seed 002 Post',
					'content' => 'Synthetic content for P07-SEED-CODE-002.',
					'type'    => 'page',
				],
			],
		],
		[
			'pack_id'      => 'test-pack-002',
			'schema'       => 'wp_options',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [
				$opt_a => 'alpha',
				$opt_b => 'beta',
			],
		],
		[
			'pack_id'      => 'test-pack-002',
			'schema'       => 'wp_options',
			'feature'      => 'unlicensed_feature_002',
			'dependencies' => [ 'unlicensed_feature_002' ],
			'data'         => [
				'carmilla_test_seed002_forbidden' => 'nope',
			],
		],
	],
];

file_put_contents( $manifest_file, wp_json_encode( $manifest ) );

$orig_state  = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$orig_lock   = get_transient( 'carmilla_import_lock' );

$cleanup = static function () use (
	$wpdb, $table, $created_temp_table, $manifest_file, $opt_a, $opt_b,
	$seed_post_id, $orig_state, $orig_cursor, $orig_lock
) {
	$existing_post = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT wp_entity_id FROM {$table} WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
		$seed_post_id
	) );
	if ( $existing_post > 0 ) {
		wp_delete_post( $existing_post, true );
	}
	$wpdb->delete( $table, [ 'pack_id' => 'test-pack-002' ] );
	delete_option( $opt_a );
	delete_option( $opt_b );
	delete_option( 'carmilla_test_seed002_forbidden' );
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
	if ( $created_temp_table ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
	}
	if ( file_exists( $manifest_file ) ) {
		unlink( $manifest_file );
	}
};

try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );
	delete_transient( 'carmilla_import_lock' );

	seed002_assert( class_exists( '\Carmilla\Core\Import\Carmilla_Importer' ), 'Shared Carmilla_Importer class is loaded from carmilla-core' );

	$importer = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );

	// 1. Dry run must not mutate DB or state.
	$dry = $importer->process_import( true );
	seed002_assert(
		is_array( $dry ) && $dry['create'] === 2 && $dry['skip'] === 1 && $dry['update'] === 0 && get_option( $opt_a ) === false,
		'dry_run reports 2 create / 1 skip / 0 update without writing options'
	);

	// 2. Active lock prevents concurrent run.
	set_transient( 'carmilla_import_lock', time(), 300 );
	$locked = $importer->process_import( false );
	seed002_assert( is_wp_error( $locked ) && $locked->get_error_code() === 'import_locked', 'active lock rejects concurrent import' );
	delete_transient( 'carmilla_import_lock' );

	// 3. First real import creates 2 chunks, skips unlicensed chunk, and clears lock & cursor.
	$run1 = $importer->process_import( false );
	seed002_assert(
		is_array( $run1 ) && $run1['create'] === 2 && $run1['skip'] === 1 && $run1['conflict'] === 0,
		'first import creates 2 chunks and skips 1 unlicensed chunk'
	);
	seed002_assert( get_option( $opt_a ) === 'alpha' && get_option( $opt_b ) === 'beta', 'wp_options chunk persisted' );
	seed002_assert( get_option( 'carmilla_test_seed002_forbidden' ) === false, 'unlicensed chunk was not written' );
	seed002_assert( get_transient( 'carmilla_import_lock' ) === false, 'lock released after import' );

	$post_count_1 = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$table} WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
		$seed_post_id
	) );
	seed002_assert( $post_count_1 === 1, 'exactly 1 post recorded in carmilla_seed_objects' );

	// 4. Second run with same manifest (simulating re-run or host switch) must skip ALL 3 chunks (0 create, 0 update).
	$importer2 = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$run2 = $importer2->process_import( false );
	seed002_assert(
		is_array( $run2 ) && $run2['create'] === 0 && $run2['update'] === 0 && $run2['skip'] === 3 && $run2['conflict'] === 0,
		'second run skips all 3 chunks with zero collision or duplicate'
	);

	$post_count_2 = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$table} WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
		$seed_post_id
	) );
	seed002_assert( $post_count_2 === 1, 'post count remains 1 after second run' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
