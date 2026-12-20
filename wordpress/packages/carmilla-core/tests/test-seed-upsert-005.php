<?php
/**
 * Focused verification for P07-SEED-CODE-005:
 * - stable seed_id lookup prevents duplicates across repeated runs (even with changed checksum)
 * - customer modifications to imported wp_posts and wp_options are strictly preserved
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$passed = 0;
$failed = 0;

function seed005_assert( bool $cond, string $label ): void {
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
$opt_key = 'carmilla_test_seed005_opt';
$manifest_file = sys_get_temp_dir() . '/carmilla-seed-upsert-005-' . uniqid( '', true ) . '.json';
$seed_post_id = 'test-seed005-post-' . substr( md5( $manifest_file ), 0, 8 );

$orig_state  = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$orig_lock   = get_transient( 'carmilla_import_lock' );

$write_manifest = static function ( string $title, string $content, string $opt_val ) use ( $manifest_file, $seed_post_id, $opt_key ): void {
	$manifest = [
		'version' => '1.0',
		'pack_id' => 'upsert-pack-005',
		'chunks'  => [
			[
				'pack_id'      => 'upsert-pack-005',
				'schema'       => 'wp_posts',
				'feature'      => 'core',
				'dependencies' => [],
				'data'         => [
					[
						'seed_id' => $seed_post_id,
						'title'   => $title,
						'content' => $content,
						'type'    => 'page',
					],
				],
			],
			[
				'pack_id'      => 'upsert-pack-005',
				'schema'       => 'wp_options',
				'feature'      => 'core',
				'dependencies' => [],
				'data'         => [ $opt_key => $opt_val ],
			],
		],
	];
	file_put_contents( $manifest_file, wp_json_encode( $manifest ) );
};

$cleanup = static function () use ( $wpdb, $table, $manifest_file, $seed_post_id, $opt_key, $orig_state, $orig_cursor, $orig_lock ) {
	$post_ids = $wpdb->get_col( $wpdb->prepare(
		"SELECT wp_entity_id FROM {$table} WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
		$seed_post_id
	) );
	foreach ( $post_ids as $pid ) {
		wp_delete_post( (int) $pid, true );
	}
	$wpdb->delete( $table, [ 'pack_id' => 'upsert-pack-005' ] );
	delete_option( $opt_key );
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
	delete_option( $opt_key );

	// 1. Initial seed import.
	$write_manifest( 'Original Seed Title', 'Original seed body', 'seed_v1' );
	$imp1 = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$run1 = $imp1->process_import( false );
	seed005_assert( $run1['create'] === 2 && $run1['conflict'] === 0, 'Initial import created post and option chunks' );

	$post_id = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT wp_entity_id FROM {$table} WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
		$seed_post_id
	) );
	seed005_assert( $post_id > 0, 'Registry recorded imported post wp_entity_id' );
	seed005_assert( get_post_meta( $post_id, '_carmilla_seed_id', true ) === $seed_post_id, 'Post meta _carmilla_seed_id matches stable key' );

	// 2. Simulate customer edits to BOTH post and option.
	wp_update_post( [
		'ID'           => $post_id,
		'post_title'   => 'Customer Custom Title',
		'post_content' => 'Customer custom content',
	] );
	update_option( $opt_key, 'customer_override' );

	// 3. Re-run with a NEW manifest checksum (forcing import_chunk execution again).
	$write_manifest( 'Seed v2 Title', 'Seed v2 body', 'seed_v2' );
	$imp2 = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$run2 = $imp2->process_import( false );
	seed005_assert( $run2['create'] === 0 && $run2['update'] === 2 && $run2['conflict'] === 0, 'Changed checksum re-evaluates chunks without creating duplicates' );

	$post_after = get_post( $post_id );
	$registry_count = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$table} WHERE seed_entity_id = %s AND wp_entity_type = 'post'",
		$seed_post_id
	) );
	seed005_assert( $registry_count === 1, 'Zero duplicate rows in carmilla_seed_objects' );
	seed005_assert( $post_after && $post_after->post_title === 'Customer Custom Title', 'Customer post title preserved' );
	seed005_assert( $post_after && $post_after->post_content === 'Customer custom content', 'Customer post content preserved' );
	seed005_assert( get_option( $opt_key ) === 'customer_override', 'Customer option value preserved' );

	// 4. Third run with identical v2 manifest skips cleanly.
	$imp3 = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$run3 = $imp3->process_import( false );
	seed005_assert( $run3['skip'] === 2 && $run3['create'] === 0 && $run3['update'] === 0, 'Identical re-run skips cleanly with 0 duplicates' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
