<?php
/**
 * Focused verification for P07-SEED-CODE-008:
 * feature snapshot & dependency-aware import:
 * - disabled feature produces 0 entities/options/registry rows
 * - active feature with missing dependency produces 0 entities/options/registry rows
 * - active feature with satisfied dependencies imports cleanly
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$passed = 0;
$failed = 0;

function seed008_assert( bool $cond, string $label ): void {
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
$manifest_file = sys_get_temp_dir() . '/carmilla-seed-deps-008-' . uniqid( '', true ) . '.json';
$uid = substr( md5( $manifest_file ), 0, 8 );
$seed_post_off = "test-seed008-off-{$uid}";
$seed_post_dep = "test-seed008-dep-{$uid}";
$opt_on  = 'carmilla_test_seed008_on';
$opt_off = 'carmilla_test_seed008_off';
$opt_dep = 'carmilla_test_seed008_dep';

$manifest = [
	'version' => '1.0',
	'pack_id' => 'deps-pack-008',
	'chunks'  => [
		[
			'pack_id'      => 'deps-pack-008',
			'schema'       => 'wp_options',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [ $opt_on => 'enabled' ],
		],
		[
			'pack_id'      => 'deps-pack-008',
			'schema'       => 'wp_posts',
			'feature'      => 'loyalty_off_008',
			'dependencies' => [ 'loyalty_off_008' ],
			'data'         => [
				[
					'seed_id' => $seed_post_off,
					'title'   => 'Disabled Feature Page',
					'content' => 'Should never be created',
					'type'    => 'page',
				],
			],
		],
		[
			'pack_id'      => 'deps-pack-008',
			'schema'       => 'wp_options',
			'feature'      => 'loyalty_off_008',
			'dependencies' => [],
			'data'         => [ $opt_off => 'should_not_exist' ],
		],
		[
			'pack_id'      => 'deps-pack-008',
			'schema'       => 'wp_posts',
			'feature'      => 'messaging',
			'dependencies' => [ 'missing_dep_008' ],
			'data'         => [
				[
					'seed_id' => $seed_post_dep,
					'title'   => 'Missing Dep Page',
					'content' => 'Should never be created',
					'type'    => 'page',
				],
			],
		],
		[
			'pack_id'      => 'deps-pack-008',
			'schema'       => 'wp_options',
			'feature'      => 'messaging',
			'dependencies' => [ 'missing_dep_008' ],
			'data'         => [ $opt_dep => 'should_not_exist' ],
		],
	],
];
file_put_contents( $manifest_file, wp_json_encode( $manifest ) );

$orig_state  = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$orig_lock   = get_transient( 'carmilla_import_lock' );

$cleanup = static function () use ( $wpdb, $table, $manifest_file, $seed_post_off, $seed_post_dep, $opt_on, $opt_off, $opt_dep, $orig_state, $orig_cursor, $orig_lock ) {
	foreach ( [ $seed_post_off, $seed_post_dep ] as $sid ) {
		$pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT wp_entity_id FROM {$table} WHERE seed_entity_id = %s", $sid ) );
		if ( $pid > 0 ) {
			wp_delete_post( $pid, true );
		}
	}
	$wpdb->delete( $table, [ 'pack_id' => 'deps-pack-008' ] );
	delete_option( $opt_on );
	delete_option( $opt_off );
	delete_option( $opt_dep );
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
	delete_option( $opt_on );
	delete_option( $opt_off );
	delete_option( $opt_dep );

	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$res = $imp->process_import( false );

	seed008_assert( $res === [ 'create' => 1, 'update' => 0, 'skip' => 4, 'conflict' => 0 ], 'Only 1 enabled+satisfied chunk created; 4 skipped' );
	seed008_assert( get_option( $opt_on ) === 'enabled', 'Enabled feature option persisted' );
	seed008_assert( get_option( $opt_off ) === false, 'Disabled feature option not created' );
	seed008_assert( get_option( $opt_dep ) === false, 'Missing-dependency feature option not created' );

	$off_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE seed_entity_id = %s", $seed_post_off ) );
	$dep_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE seed_entity_id = %s", $seed_post_dep ) );
	seed008_assert( $off_count === 0, 'Zero registry/page rows for disabled feature' );
	seed008_assert( $dep_count === 0, 'Zero registry/page rows for missing dependency' );

	// Now simulate enabling missing_dep_008 on a subsequent run; previously imported core chunk must skip.
	$enable_dep = static function ( $features ) {
		$features[] = 'missing_dep_008';
		return $features;
	};
	add_filter( 'carmilla_active_features', $enable_dep );
	try {
		$imp2 = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
		$res2 = $imp2->process_import( false );
		seed008_assert( $res2['create'] === 2 && $res2['skip'] === 3 && $res2['update'] === 0, 'Enabling dependency imports only its 2 chunks while skipping core + disabled' );
		seed008_assert( get_option( $opt_dep ) === 'should_not_exist', 'Newly satisfied dependency option imported' );
		seed008_assert( get_option( $opt_off ) === false, 'Still-disabled feature remains untouched' );
	} finally {
		remove_filter( 'carmilla_active_features', $enable_dep );
	}
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
