<?php
/**
 * Focused verification for P07-SEED-DATA-014 (psych-synthetic-fa-v1):
 * - valid JSON parseable by PHP (no UTF-8 BOM)
 * - includes non-diagnostic disclaimer page
 * - includes synthetic assessments free of copyrighted clinical instruments (BDI/MMPI/SCL-90/MBTI/PHQ-9/GAD-7)
 * - strictly ZERO response/result chunks and ZERO real phone/email PII
 * - feature dependency "psych.assessment" gating verified with Carmilla_Importer dry-run
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$manifest_path = '/tmp/psych-synthetic-fa-v1.json';
if ( ! file_exists( $manifest_path ) ) {
	$manifest_path = '/var/www/html/wp-content/plugins/carmilla-bridge/seeds/psych-synthetic-fa-v1.json';
}

$passed = 0;
$failed = 0;

function seed014_assert( bool $cond, string $label ): void {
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

seed014_assert( is_array( $json ) && ( $json['pack_id'] ?? '' ) === 'psych-synthetic-fa-v1', 'Valid JSON with pack_id=psych-synthetic-fa-v1 (no UTF-8 BOM)' );

$has_disclaimer = false;
$assessments = 0;
$has_response_chunk = false;
$all_deps_psych = true;

foreach ( ( $json['chunks'] ?? [] ) as $chunk ) {
	$schema = $chunk['schema'] ?? '';
	$data = $chunk['data'] ?? [];
	if ( ! in_array( 'psych.assessment', (array) ( $chunk['dependencies'] ?? [] ), true ) ) {
		$all_deps_psych = false;
	}
	if ( stripos( $schema, 'response' ) !== false || stripos( $schema, 'result' ) !== false ) {
		$has_response_chunk = true;
	}
	if ( $schema === 'wp_posts' ) {
		foreach ( $data as $post ) {
			if ( stripos( (string) ( $post['seed_id'] ?? '' ), 'disclaimer' ) !== false ) {
				$has_disclaimer = true;
			}
		}
	} elseif ( $schema === 'psych_assessments' ) {
		$assessments = count( $data );
	}
}

$chunks_raw = wp_json_encode( $json['chunks'] ?? [] );
$copyrighted = (bool) preg_match( '/\b(BDI|MMPI|SCL-?90|MBTI|PHQ-?9|GAD-?7)\b/i', (string) $chunks_raw );
$has_pii = (bool) preg_match( '/09\d{9}/', (string) $chunks_raw ) || (bool) preg_match( '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', (string) $chunks_raw );

seed014_assert( $has_disclaimer, 'Non-diagnostic disclaimer page present' );
seed014_assert( $assessments > 0, "Synthetic assessments chunk non-empty ({$assessments})" );
seed014_assert( ! $copyrighted, 'No copyrighted clinical instruments referenced (BDI/MMPI/SCL-90/MBTI/PHQ-9/GAD-7)' );
seed014_assert( ! $has_response_chunk && ! $has_pii, 'Zero response/result chunks and zero real phone/email PII' );
seed014_assert( $all_deps_psych && count( $json['chunks'] ?? [] ) === 2, 'All 2 chunks declare psych.assessment dependency' );

$orig_state = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$enable_psych = static function ( $features ) {
	$features[] = 'psych.assessment';
	return $features;
};
try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );
	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_path );
	$dry_off = $imp->process_import( true );
	seed014_assert(
		is_array( $dry_off ) && $dry_off['create'] === 0 && $dry_off['skip'] === 2,
		'With psych.assessment inactive, dry-run skips all 2 chunks (0/0/2/0)'
	);

	add_filter( 'carmilla_active_features', $enable_psych );
	$dry_on = $imp->process_import( true );
	seed014_assert(
		is_array( $dry_on ) && $dry_on['create'] === 2 && $dry_on['skip'] === 0 && $dry_on['conflict'] === 0,
		'With psych.assessment active, dry-run previews create=2, skip=0, conflict=0'
	);
} finally {
	remove_filter( 'carmilla_active_features', $enable_psych );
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
