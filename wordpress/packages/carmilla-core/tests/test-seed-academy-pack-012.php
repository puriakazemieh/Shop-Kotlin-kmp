<?php
/**
 * Focused verification for P07-SEED-DATA-012 (academy-fa-v1):
 * - valid JSON parseable by PHP (no UTF-8 BOM)
 * - >= 2 free courses and >= 2 paid courses
 * - sections, lessons, quizzes, certificates, and entitlements chunks present
 * - feature dependency "academy.core" gating verified with Carmilla_Importer dry-run
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$manifest_path = '/tmp/academy-fa-v1.json';
if ( ! file_exists( $manifest_path ) ) {
	$manifest_path = '/var/www/html/wp-content/plugins/carmilla-bridge/seeds/academy-fa-v1.json';
}

$passed = 0;
$failed = 0;

function seed012_assert( bool $cond, string $label ): void {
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

seed012_assert( is_array( $json ) && ( $json['pack_id'] ?? '' ) === 'academy-fa-v1', 'Valid JSON with pack_id=academy-fa-v1' );

$schemas = [];
$free_count = 0;
$paid_count = 0;
$all_deps_academy = true;

foreach ( ( $json['chunks'] ?? [] ) as $chunk ) {
	$schema = $chunk['schema'] ?? '';
	$data = $chunk['data'] ?? [];
	$schemas[ $schema ] = count( $data );
	if ( ! in_array( 'academy.core', (array) ( $chunk['dependencies'] ?? [] ), true ) ) {
		$all_deps_academy = false;
	}
	if ( $schema === 'academy_courses' ) {
		foreach ( $data as $c ) {
			if ( ! empty( $c['is_free'] ) || ( isset( $c['price'] ) && (float) $c['price'] == 0.0 ) ) {
				$free_count++;
			} else {
				$paid_count++;
			}
		}
	}
}

seed012_assert( $free_count >= 2 && $paid_count >= 2, "Courses include >= 2 free ({$free_count}) and >= 2 paid ({$paid_count})" );
seed012_assert( ( $schemas['academy_sections'] ?? 0 ) > 0, 'academy_sections chunk non-empty (' . ( $schemas['academy_sections'] ?? 0 ) . ')' );
seed012_assert( ( $schemas['academy_lessons'] ?? 0 ) > 0, 'academy_lessons chunk non-empty (' . ( $schemas['academy_lessons'] ?? 0 ) . ')' );
seed012_assert( ( $schemas['academy_quizzes'] ?? 0 ) > 0, 'academy_quizzes chunk non-empty (' . ( $schemas['academy_quizzes'] ?? 0 ) . ')' );
seed012_assert( ( $schemas['academy_certificates'] ?? 0 ) > 0, 'academy_certificates chunk non-empty (' . ( $schemas['academy_certificates'] ?? 0 ) . ')' );
seed012_assert( ( $schemas['academy_entitlements'] ?? 0 ) > 0, 'academy_entitlements chunk non-empty (' . ( $schemas['academy_entitlements'] ?? 0 ) . ')' );
seed012_assert( $all_deps_academy && count( $json['chunks'] ?? [] ) === 6, 'All 6 chunks declare academy.core dependency' );

$orig_state = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$enable_academy = static function ( $features ) {
	$features[] = 'academy.core';
	return $features;
};
try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );
	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_path );
	$dry_off = $imp->process_import( true );
	seed012_assert(
		is_array( $dry_off ) && $dry_off['create'] === 0 && $dry_off['skip'] === 6,
		'With academy.core inactive, dry-run skips all 6 chunks (0/0/6/0)'
	);

	add_filter( 'carmilla_active_features', $enable_academy );
	$dry_on = $imp->process_import( true );
	seed012_assert(
		is_array( $dry_on ) && $dry_on['create'] === 6 && $dry_on['skip'] === 0 && $dry_on['conflict'] === 0,
		'With academy.core active, dry-run previews create=6, skip=0, conflict=0'
	);
} finally {
	remove_filter( 'carmilla_active_features', $enable_academy );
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
