<?php
/**
 * Focused verification for P07-MIGRATION-CODE-019:
 * - delta import uses record_hash to skip unchanged, update modified, and insert new records
 * - URL/domain/media rewrite replaces legacy domain accurately and safely no-ops on empty args
 * - relations remain intact across delta runs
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

function mig019_assert( bool $cond, string $label ): void {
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
$site_uuid = 'test-delta-019-' . uniqid( '', false );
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

	// 1. Direct URL/media rewrite checks.
	$rewritten = $migrator->rewrite_urls(
		'<a href="https://legacy.example/a">A</a><img src="https://legacy.example/wp-content/uploads/pic.png">',
		'https://legacy.example',
		'https://shop.example'
	);
	mig019_assert(
		strpos( $rewritten, 'https://legacy.example' ) === false
			&& strpos( $rewritten, 'https://shop.example/a' ) !== false
			&& strpos( $rewritten, 'https://shop.example/wp-content/uploads/pic.png' ) !== false,
		'rewrite_urls replaces both link and media URLs cleanly'
	);
	mig019_assert(
		$migrator->rewrite_urls( 'https://legacy.example/x', '', 'https://shop.example' ) === 'https://legacy.example/x',
		'rewrite_urls no-ops safely when legacy_domain is empty'
	);

	// 2. Initial import (3 records).
	$batch1 = [
		[ 'id' => 'p-1', 'parent_id' => 0, 'title' => 'Parent', 'content' => 'https://legacy.example/p', 'type' => 'page', 'status' => 'publish' ],
		[ 'id' => 'c-1', 'parent_id' => 'p-1', 'title' => 'Child 1', 'content' => 'https://legacy.example/c1', 'type' => 'page', 'status' => 'publish' ],
		[ 'id' => 'u-1', 'parent_id' => 0, 'title' => 'Unchanged', 'content' => 'https://legacy.example/u', 'type' => 'page', 'status' => 'publish' ],
	];
	$r1 = $migrator->process_pass_one( $batch1, $site_uuid, 'https://legacy.example', 'https://shop.example' );
	$migrator->process_pass_two( $batch1, $site_uuid );

	$p1_map = $migrator->get_mapping( $site_uuid, 'post', 'p-1' );
	$c1_map = $migrator->get_mapping( $site_uuid, 'post', 'c-1' );
	$u1_map = $migrator->get_mapping( $site_uuid, 'post', 'u-1' );
	$created_ids = [ (int) $p1_map->local_id, (int) $c1_map->local_id, (int) $u1_map->local_id ];

	mig019_assert( $r1 === [ 'skipped' => 0, 'updated' => 0, 'inserted' => 3, 'rejected' => 0 ], 'Initial batch inserted=3' );
	$u1_hash_before = (string) $u1_map->record_hash;
	$c1_hash_before = (string) $c1_map->record_hash;

	// 3. Delta batch: p-1 unchanged, u-1 unchanged, c-1 modified, c-2 new referencing p-1.
	$batch2 = [
		$batch1[0],
		[ 'id' => 'c-1', 'parent_id' => 'p-1', 'title' => 'Child 1 Updated', 'content' => 'https://legacy.example/c1-new', 'type' => 'page', 'status' => 'publish' ],
		$batch1[2],
		[ 'id' => 'c-2', 'parent_id' => 'p-1', 'title' => 'Child 2 New', 'content' => 'https://legacy.example/c2', 'type' => 'page', 'status' => 'publish' ],
	];
	$r2 = $migrator->process_pass_one( $batch2, $site_uuid, 'https://legacy.example', 'https://shop.example' );
	$migrator->process_pass_two( $batch2, $site_uuid );

	$c2_map = $migrator->get_mapping( $site_uuid, 'post', 'c-2' );
	$created_ids[] = (int) ( $c2_map->local_id ?? 0 );
	$c1_map_after = $migrator->get_mapping( $site_uuid, 'post', 'c-1' );
	$u1_map_after = $migrator->get_mapping( $site_uuid, 'post', 'u-1' );

	mig019_assert( $r2 === [ 'skipped' => 2, 'updated' => 1, 'inserted' => 1, 'rejected' => 0 ], 'Delta batch: skipped=2, updated=1, inserted=1' );
	mig019_assert( (string) $u1_map_after->record_hash === $u1_hash_before, 'Unchanged record hash remained identical' );
	mig019_assert( (string) $c1_map_after->record_hash !== $c1_hash_before, 'Modified record hash updated' );
	mig019_assert( (int) get_post( (int) $c2_map->local_id )->post_parent === (int) $p1_map->local_id, 'New delta child linked to existing parent local_id' );
	mig019_assert( strpos( get_post( (int) $c1_map->local_id )->post_content, 'https://shop.example/c1-new' ) !== false, 'Updated record URL rewritten to new domain' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
