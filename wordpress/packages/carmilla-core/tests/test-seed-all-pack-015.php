<?php
/**
 * Focused verification for P07-SEED-DATA-015 (all-fa-v1 composition):
 * - valid JSON parseable by PHP (no UTF-8 BOM)
 * - uses includes[] composition with zero duplicate inline chunks
 * - resolves all 5 child packs (2 + 3 + 6 + 4 + 2 = 17 chunks)
 * - feature gating works across composite pack (default core-only: 2/0/15/0; all 5 active: 17/0/0/0)
 * - realpath tracking prevents duplicate loads & cycles
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$seeds_dir = '/tmp/carmilla-seeds-015';
$manifest_path = $seeds_dir . '/all-fa-v1.json';

$passed = 0;
$failed = 0;

function seed015_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

$raw = file_exists( $manifest_path ) ? file_get_contents( $manifest_path ) : '';
$json = json_decode( (string) $raw, true );

seed015_assert( is_array( $json ) && ( $json['pack_id'] ?? '' ) === 'all-fa-v1', 'Valid JSON with pack_id=all-fa-v1 (no UTF-8 BOM)' );
$expected_includes = [
	'base-fa-v1.json',
	'shop-fa-v1.json',
	'academy-fa-v1.json',
	'clinic-public-fa-v1.json',
	'psych-synthetic-fa-v1.json',
];
seed015_assert(
	( $json['includes'] ?? [] ) === $expected_includes && empty( $json['chunks'] ),
	'all-fa-v1 uses includes[] composition with zero duplicate inline chunks'
);

$orig_state = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$enable_all = static function ( $features ) {
	return array_unique( array_merge( $features, [ 'core', 'woo', 'academy.core', 'clinic.booking', 'psych.assessment' ] ) );
};
$cycle_file = $seeds_dir . '/cycle-test-015.json';

try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );

	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_path );
	$dry_core = $imp->process_import( true );
	seed015_assert(
		is_array( $dry_core ) && $dry_core['create'] === 2 && $dry_core['skip'] === 15 && $dry_core['update'] === 0 && $dry_core['conflict'] === 0,
		'Composite dry-run with default core only: create=2, skip=15 (17 total chunks)'
	);

	add_filter( 'carmilla_active_features', $enable_all );
	$dry_all = $imp->process_import( true );
	seed015_assert(
		is_array( $dry_all ) && $dry_all['create'] === 17 && $dry_all['skip'] === 0 && $dry_all['update'] === 0 && $dry_all['conflict'] === 0,
		'Composite dry-run with all 5 features active: create=17, skip=0'
	);

	// Duplicate include + self-cycle must resolve base-fa-v1.json ONLY ONCE (2 chunks, never 4 or loop).
	file_put_contents( $cycle_file, wp_json_encode( [
		'version'  => '1.0',
		'pack_id'  => 'cycle-test-015',
		'includes' => [ 'base-fa-v1.json', 'base-fa-v1.json', 'cycle-test-015.json' ],
		'chunks'   => [],
	] ) );
	$imp_cycle = new \Carmilla\Core\Import\Carmilla_Importer( $cycle_file );
	$dry_cycle = $imp_cycle->process_import( true );
	seed015_assert(
		is_array( $dry_cycle ) && $dry_cycle['create'] === 2 && $dry_cycle['skip'] === 0 && $dry_cycle['conflict'] === 0,
		'Duplicate include + self-cycle resolves base-fa-v1.json exactly once (create=2)'
	);
} finally {
	remove_filter( 'carmilla_active_features', $enable_all );
	if ( file_exists( $cycle_file ) ) {
		unlink( $cycle_file );
	}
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
