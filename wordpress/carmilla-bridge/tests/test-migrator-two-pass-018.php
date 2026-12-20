<?php
/**
 * Focused verification for P07-MIGRATION-CODE-018:
 * - (sourceSiteUuid, sourceObjectId) UNIQUE mapping table
 * - two-pass relation resolution (child listed BEFORE parent resolves post_parent cleanly)
 * - second run with unchanged hash skips (0 duplicate)
 * - second run with changed record UPDATES existing local_id (0 duplicate)
 * - denied post types rejected
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$base = dirname( __DIR__ ) . '/includes/Migration';
require_once $base . '/Migration_Config.php';
require_once $base . '/Migrator.php';

$passed = 0;
$failed = 0;

function mig018_assert( bool $cond, string $label ): void {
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
$site_uuid = 'test-site-uuid-018-' . uniqid( '', false );
$map_table = $wpdb->prefix . 'carmilla_migration_map';
$created_ids = [];

$cleanup = static function () use ( $wpdb, $map_table, $site_uuid, &$created_ids ) {
	foreach ( $created_ids as $pid ) {
		if ( $pid > 0 && get_post( $pid ) ) {
			wp_delete_post( $pid, true );
		}
	}
	$wpdb->delete( $map_table, [ 'source_site_uuid' => $site_uuid ] );
};

try {
	$migrator = new \Carmilla\Bridge\Migration\Migrator();

	// Child intentionally appears BEFORE parent to prove two-pass relation resolution.
	$records_v1 = [
		[
			'id'        => 'legacy-child-1',
			'parent_id' => 'legacy-parent-1',
			'title'     => 'Legacy Child V1',
			'content'   => 'Link to https://old.example/page',
			'type'      => 'page',
			'status'    => 'publish',
			'meta'      => [ 'safe_meta_018' => 'val1' ],
		],
		[
			'id'        => 'legacy-parent-1',
			'parent_id' => 0,
			'title'     => 'Legacy Parent V1',
			'content'   => 'Parent body',
			'type'      => 'page',
			'status'    => 'publish',
		],
		[
			'id'    => 'legacy-denied-1',
			'title' => 'Denied Post Type',
			'type'  => 'revision',
		],
	];

	// Run 1: Insert 2, reject 1 denied post type.
	$r1 = $migrator->process_pass_one( $records_v1, $site_uuid, 'https://old.example', 'https://new.example' );
	$migrator->process_pass_two( $records_v1, $site_uuid );

	$child_map  = $migrator->get_mapping( $site_uuid, 'post', 'legacy-child-1' );
	$parent_map = $migrator->get_mapping( $site_uuid, 'post', 'legacy-parent-1' );
	$child_id   = (int) ( $child_map->local_id ?? 0 );
	$parent_id  = (int) ( $parent_map->local_id ?? 0 );
	$created_ids = [ $child_id, $parent_id ];

	mig018_assert( $r1 === [ 'skipped' => 0, 'updated' => 0, 'inserted' => 2, 'rejected' => 1 ], 'Pass 1 inserted=2, rejected=1 denied type' );
	mig018_assert( $child_id > 0 && $parent_id > 0, 'Both child and parent mappings persisted' );

	$child_post = get_post( $child_id );
	mig018_assert( $child_post && (int) $child_post->post_parent === $parent_id, 'Pass 2 resolved child post_parent to new parent local_id' );
	mig018_assert( $child_post && strpos( $child_post->post_content, 'https://new.example/page' ) !== false, 'URL rewrite replaced legacy domain with new domain' );

	// Run 2: Identical records -> skipped=2, inserted=0, updated=0.
	$r2 = $migrator->process_pass_one( $records_v1, $site_uuid, 'https://old.example', 'https://new.example' );
	mig018_assert( $r2 === [ 'skipped' => 2, 'updated' => 0, 'inserted' => 0, 'rejected' => 1 ], 'Unchanged second run skips both records (0 duplicate)' );

	// Run 3: Modified child -> updated=1 on SAME local_id, NOT duplicate!
	$records_v2 = $records_v1;
	$records_v2[0]['title'] = 'Legacy Child V2';
	$r3 = $migrator->process_pass_one( $records_v2, $site_uuid, 'https://old.example', 'https://new.example' );
	$child_map_v2 = $migrator->get_mapping( $site_uuid, 'post', 'legacy-child-1' );
	$child_post_v2 = get_post( $child_id );
	$map_count = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$map_table} WHERE source_site_uuid = %s AND source_object_id = %s",
		$site_uuid,
		'legacy-child-1'
	) );

	mig018_assert( $r3 === [ 'skipped' => 1, 'updated' => 1, 'inserted' => 0, 'rejected' => 1 ], 'Modified second run updates=1, inserts=0' );
	mig018_assert( (int) ( $child_map_v2->local_id ?? 0 ) === $child_id && $map_count === 1, 'Mapping preserved same local_id with count=1 (no duplicate)' );
	mig018_assert( $child_post_v2 && $child_post_v2->post_title === 'Legacy Child V2', 'Existing local post title updated in place' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
