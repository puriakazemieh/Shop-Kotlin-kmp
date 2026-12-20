<?php
/**
 * Focused verification for P07-SEED-CODE-009:
 * wp_media import strictly rejects:
 * - non-HTTPS URLs (http://, file://)
 * - userinfo in URLs
 * - non-allowlisted domains (hotlink/SSRF)
 * - disallowed MIME/extensions (.svg, .php, .html)
 * - missing license when carmilla_seed_require_license is enabled
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$passed = 0;
$failed = 0;

function seed009_assert( bool $cond, string $label ): void {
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
$manifest_file = sys_get_temp_dir() . '/carmilla-seed-media-009-' . uniqid( '', true ) . '.json';
$requested_urls = [];

$http_interceptor = static function ( $preempt, $args, $url ) use ( &$requested_urls ) {
	$requested_urls[] = $url;
	return new \WP_Error( 'sandbox_blocked', 'Blocked in unit test' );
};
add_filter( 'pre_http_request', $http_interceptor, 10, 3 );

$require_license = static function () {
	return true;
};
add_filter( 'carmilla_seed_require_license', $require_license );

$manifest = [
	'version' => '1.0',
	'pack_id' => 'media-pack-009',
	'chunks'  => [
		[
			'pack_id'      => 'media-pack-009',
			'schema'       => 'wp_media',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [
				[ 'seed_id' => 'm-http', 'url' => 'http://assets.carmilla.com/pic.png', 'license' => 'CC0' ],
				[ 'seed_id' => 'm-userinfo', 'url' => 'https://user:pass@assets.carmilla.com/pic.png', 'license' => 'CC0' ],
				[ 'seed_id' => 'm-foreign', 'url' => 'https://evil.example/pic.png', 'license' => 'CC0' ],
				[ 'seed_id' => 'm-svg', 'url' => 'https://assets.carmilla.com/xss.svg', 'license' => 'CC0' ],
				[ 'seed_id' => 'm-php', 'url' => 'https://assets.carmilla.com/shell.php', 'license' => 'CC0' ],
				[ 'seed_id' => 'm-unlicensed', 'url' => 'https://assets.carmilla.com/unlicensed.jpg' ],
				[ 'seed_id' => 'm-valid', 'url' => 'https://assets.carmilla.com/ok.png', 'license' => 'CC0' ],
			],
		],
	],
];
file_put_contents( $manifest_file, wp_json_encode( $manifest ) );

$orig_state  = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$orig_lock   = get_transient( 'carmilla_import_lock' );

$cleanup = static function () use ( $wpdb, $table, $manifest_file, $http_interceptor, $require_license, $orig_state, $orig_cursor, $orig_lock ) {
	remove_filter( 'pre_http_request', $http_interceptor, 10 );
	remove_filter( 'carmilla_seed_require_license', $require_license );
	$wpdb->delete( $table, [ 'pack_id' => 'media-pack-009' ] );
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

	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$res = $imp->process_import( false );

	seed009_assert( is_array( $res ) && $res['conflict'] === 0, 'wp_media chunk processed without fatal/conflict' );
	seed009_assert( count( $requested_urls ) === 1, 'Exactly 1 valid URL attempted outbound fetch; 6 unsafe/unlicensed rejected' );
	seed009_assert( ( $requested_urls[0] ?? '' ) === 'https://assets.carmilla.com/ok.png', 'Only allowlisted HTTPS licensed PNG passed guard' );
	seed009_assert( ! in_array( 'http://assets.carmilla.com/pic.png', $requested_urls, true ), 'HTTP downgrade blocked' );
	seed009_assert( ! in_array( 'https://user:pass@assets.carmilla.com/pic.png', $requested_urls, true ), 'Userinfo URL blocked' );
	seed009_assert( ! in_array( 'https://evil.example/pic.png', $requested_urls, true ), 'Non-allowlisted domain blocked' );
	seed009_assert( ! in_array( 'https://assets.carmilla.com/xss.svg', $requested_urls, true ), 'SVG extension blocked' );
	seed009_assert( ! in_array( 'https://assets.carmilla.com/shell.php', $requested_urls, true ), 'PHP extension blocked' );
	seed009_assert( ! in_array( 'https://assets.carmilla.com/unlicensed.jpg', $requested_urls, true ), 'Unlicensed asset blocked when require_license=true' );
} finally {
	$cleanup();
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
