<?php
/**
 * Focused verification for P07-SEED-CODE-007:
 * rollback_import() deletes ONLY unmodified seed-created objects,
 * preserves customer-modified objects (reported as skipped_modified),
 * and never touches unrelated customer posts/options.
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$passed = 0;
$failed = 0;

function seed007_assert( bool $cond, string $label ): void {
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
$opt_clean = 'carmilla_test_seed007_opt_clean';
$opt_dirty = 'carmilla_test_seed007_opt_dirty';
$manifest_file = sys_get_temp_dir() . '/carmilla-seed-rollback-007-' . uniqid( '', true ) . '.json';
$uid = substr( md5( $manifest_file ), 0, 8 );
$seed_post_clean = "test-seed007-clean-{$uid}";
$seed_post_dirty = "test-seed007-dirty-{$uid}";

$manifest = [
	'version' => '1.0',
	'pack_id' => 'rollback-pack-007',
	'chunks'  => [
		[
			'pack_id'      => 'rollback-pack-007',
			'schema'       => 'wp_posts',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [
				[
					'seed_id' => $seed_post_clean,
					'title'   => 'Clean Seed Post',
					'content' => 'Unmodified seed post',
					'type'    => 'page',
				],
				[
					'seed_id' => $seed_post_dirty,
					'title'   => 'Dirty Seed Post',
					'content' => 'Will be edited by customer',
					'type'    => 'page',
				],
			],
		],
		[
			'pack_id'      => 'rollback-pack-007',
			'schema'       => 'wp_options',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [
				$opt_clean => 'seed_clean_val',
				$opt_dirty => 'seed_dirty_val',
			],
		],
	],
];
file_put_contents( $manifest_file, wp_json_encode( $manifest ) );

$orig_state  = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$orig_lock   = get_transient( 'carmilla_import_lock' );
$customer_post_id = 0;
$dirty_post_id = 0;
$clean_post_id = 0;

$cleanup = static function () use ( $wpdb, $table, $manifest_file, $opt_clean, $opt_dirty, &$customer_post_id, &$dirty_post_id, &$clean_post_id, $orig_state, $orig_cursor, $orig_lock ) {
	foreach ( [ $customer_post_id, $dirty_post_id, $clean_post_id ] as $pid ) {
		if ( $pid > 0 && get_post( $pid ) ) {
			wp_delete_post( $pid, true );
		}
	}
	$wpdb->delete( $table, [ 'pack_id' => 'rollback-pack-007' ] );
	delete_option( $opt_clean );
	delete_option( $opt_dirty );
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
	delete_option( $opt_clean );
	delete_option( $opt_dirty );

	// 1. Create an unrelated customer post that must NEVER be touched.
	$customer_post_id = wp_insert_post( [
		'post_title'   => 'Customer Owned Post 007',
		'post_content' => 'Do not delete',
		'post_type'    => 'page',
		'post_status'  => 'publish',
	] );
	seed007_assert( $customer_post_id > 0, 'Created unrelated customer post' );

	// 2. Import seed pack.
	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$imp->process_import( false );

	$clean_post_id = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT wp_entity_id FROM {$table} WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
		$seed_post_clean
	) );
	$dirty_post_id = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT wp_entity_id FROM {$table} WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
		$seed_post_dirty
	) );
	seed007_assert( $clean_post_id > 0 && $dirty_post_id > 0, 'Both seed posts created and registered' );

	// 3. Simulate customer edits on one post (guaranteed different post_modified timestamp) and one option.
	$wpdb->update(
		$wpdb->posts,
		[
			'post_title'        => 'Customer Edited Seed Post',
			'post_modified'     => '2030-01-01 00:00:00',
			'post_modified_gmt' => '2030-01-01 00:00:00',
		],
		[ 'ID' => $dirty_post_id ]
	);
	clean_post_cache( $dirty_post_id );
	update_option( $opt_dirty, 'customer_modified_val' );

	// 4. Execute rollback.
	$rb = $imp->rollback_import();
	seed007_assert( is_array( $rb ) && $rb['deleted'] === 2 && $rb['skipped_modified'] === 2, 'Rollback deleted=2 and skipped_modified=2' );
	seed007_assert( get_post( $clean_post_id ) === null, 'Unmodified seed post was deleted' );
	seed007_assert( get_option( $opt_clean ) === false, 'Unmodified seed option was deleted' );
	seed007_assert( get_post( $dirty_post_id ) !== null && get_post( $dirty_post_id )->post_title === 'Customer Edited Seed Post', 'Customer-modified seed post was preserved' );
	seed007_assert( get_option( $opt_dirty ) === 'customer_modified_val', 'Customer-modified seed option was preserved' );
	seed007_assert( get_post( $customer_post_id ) !== null, 'Unrelated customer post was untouched' );
	seed007_assert( get_option( 'carmilla_import_state' ) === false && get_option( 'carmilla_import_cursor' ) === false, 'State and cursor reset after rollback' );

	$clean_reg_left = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$table} WHERE seed_entity_id = %s",
		$seed_post_clean
	) );
	seed007_assert( $clean_reg_left === 0, 'Deleted seed post removed from carmilla_seed_objects registry' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
