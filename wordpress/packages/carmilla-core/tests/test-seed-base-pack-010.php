<?php
/**
 * Focused verification for P07-SEED-DATA-010 (base-fa-v1):
 * - valid JSON manifest with pack_id=base-fa-v1
 * - includes 5 required pages (home, about, contact, privacy, terms)
 * - includes >= 6 blog posts with synthetic RTL Persian content
 * - dry-run against shared Carmilla_Importer succeeds (create=2, conflict=0)
 * - no real PII/email/phone/secret patterns
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$manifest_path = '/tmp/base-fa-v1.json';
if ( ! file_exists( $manifest_path ) ) {
	$manifest_path = '/var/www/html/wp-content/plugins/carmilla-bridge/seeds/base-fa-v1.json';
}

$passed = 0;
$failed = 0;

function seed010_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

$raw = file_get_contents( $manifest_path );
$json = json_decode( (string) $raw, true );

seed010_assert( is_array( $json ) && ( $json['pack_id'] ?? '' ) === 'base-fa-v1', 'Valid JSON with pack_id=base-fa-v1' );
seed010_assert( ( $json['version'] ?? '' ) === '1.0', 'Manifest version=1.0' );

$pages = [];
$posts = [];
$has_persian = false;
foreach ( ( $json['chunks'] ?? [] ) as $chunk ) {
	if ( ( $chunk['schema'] ?? '' ) === 'wp_posts' ) {
		foreach ( ( $chunk['data'] ?? [] ) as $item ) {
			if ( ( $item['type'] ?? '' ) === 'page' ) {
				$pages[] = $item['seed_id'] ?? '';
			} elseif ( ( $item['type'] ?? '' ) === 'post' ) {
				$posts[] = $item['seed_id'] ?? '';
			}
			if ( preg_match( '/[\x{0600}-\x{06FF}]/u', (string) ( $item['title'] ?? '' ) ) ) {
				$has_persian = true;
			}
		}
	}
}

$required_pages = [ 'page-home', 'page-about', 'page-contact', 'page-privacy', 'page-terms' ];
seed010_assert( empty( array_diff( $required_pages, $pages ) ), 'All 5 required pages present (home, about, contact, privacy, terms)' );
seed010_assert( count( $posts ) >= 6, 'At least 6 blog posts present (' . count( $posts ) . ')' );
seed010_assert( $has_persian, 'Contains RTL Persian synthetic content' );
seed010_assert( ! preg_match( '/09\d{9}/', (string) $raw ) && ! preg_match( '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', (string) $raw ), 'No real phone numbers or email addresses bundled' );

$orig_state = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );
	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_path );
	$dry = $imp->process_import( true );
	seed010_assert(
		is_array( $dry ) && $dry['create'] === 2 && $dry['update'] === 0 && $dry['skip'] === 0 && $dry['conflict'] === 0,
		'Carmilla_Importer dry-run reports create=2, update=0, skip=0, conflict=0'
	);
} finally {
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
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
