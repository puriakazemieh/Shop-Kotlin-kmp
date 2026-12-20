<?php
/**
 * Focused verification for P07-SEED-SEC-CODE-030:
 * - rejects private/loopback/metadata hosts EVEN if filter-allowlisted
 * - enforces redirection=0 and reject_unsafe_urls=true during media_sideload_image()
 * - removes temporary http_request_args filter immediately after media_sideload_image()
 * - prevents synthetic 302 redirect to metadata endpoint from being followed
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$passed = 0;
$failed = 0;

function sec030_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

$captured_args = [];
$requested_urls = [];

$allow_dangerous_test_filter = static function ( $domains ) {
	return array_merge( (array) $domains, [ '127.0.0.1', '169.254.169.254', 'localhost', 'metadata.google.internal', 'assets.carmilla.com' ] );
};
$http_interceptor = static function ( $preempt, $args, $url ) use ( &$captured_args, &$requested_urls ) {
	$requested_urls[] = $url;
	$captured_args[] = [
		'url'                => $url,
		'redirection'        => $args['redirection'] ?? null,
		'reject_unsafe_urls' => $args['reject_unsafe_urls'] ?? null,
	];
	// Simulate attacker redirect to cloud metadata endpoint.
	return [
		'headers'  => [ 'location' => 'http://169.254.169.254/latest/meta-data/' ],
		'body'     => '',
		'response' => [ 'code' => 302, 'message' => 'Found' ],
		'cookies'  => [],
		'filename' => null,
	];
};

add_filter( 'carmilla_seed_allowed_domains', $allow_dangerous_test_filter );
add_filter( 'pre_http_request', $http_interceptor, 10, 3 );

$manifest_file = sys_get_temp_dir() . '/carmilla-seed-ssrf-030-' . uniqid( '', true ) . '.json';
$manifest = [
	'version' => '1.0',
	'pack_id' => 'ssrf-pack-030',
	'chunks'  => [
		[
			'pack_id'      => 'ssrf-pack-030',
			'schema'       => 'wp_media',
			'feature'      => 'core',
			'dependencies' => [],
			'data'         => [
				[ 'seed_id' => 's-loopback', 'url' => 'https://127.0.0.1/a.png' ],
				[ 'seed_id' => 's-metadata-ip', 'url' => 'https://169.254.169.254/a.png' ],
				[ 'seed_id' => 's-localhost', 'url' => 'https://localhost/a.png' ],
				[ 'seed_id' => 's-metadata-host', 'url' => 'https://metadata.google.internal/a.png' ],
				[ 'seed_id' => 's-local-tld', 'url' => 'https://carmilla.local/a.png' ],
				[ 'seed_id' => 's-valid-redirect', 'url' => 'https://assets.carmilla.com/redirect.png' ],
			],
		],
	],
];
file_put_contents( $manifest_file, wp_json_encode( $manifest ) );

$orig_state  = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$orig_lock   = get_transient( 'carmilla_import_lock' );

try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );
	delete_transient( 'carmilla_import_lock' );

	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_file );
	$imp->process_import( false );

	sec030_assert( count( $requested_urls ) === 1, 'Only public allowlisted host attempted fetch; all 5 unsafe/private/metadata hosts blocked' );
	sec030_assert( ( $requested_urls[0] ?? '' ) === 'https://assets.carmilla.com/redirect.png', 'Only assets.carmilla.com reached HTTP layer' );
	sec030_assert( ! empty( $captured_args ) && $captured_args[0]['redirection'] === 0, 'http_request_args forced redirection=0 (blocks 302 pivot)' );
	sec030_assert( ! empty( $captured_args ) && $captured_args[0]['reject_unsafe_urls'] === true, 'http_request_args forced reject_unsafe_urls=true (DNS/IP SSRF guard)' );
	sec030_assert( ! in_array( 'http://169.254.169.254/latest/meta-data/', $requested_urls, true ), 'Redirect to metadata endpoint was not followed' );
} finally {
	remove_filter( 'carmilla_seed_allowed_domains', $allow_dangerous_test_filter );
	remove_filter( 'pre_http_request', $http_interceptor, 10 );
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
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
