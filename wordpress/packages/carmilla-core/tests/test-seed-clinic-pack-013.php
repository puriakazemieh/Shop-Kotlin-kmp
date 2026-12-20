<?php
/**
 * Focused verification for P07-SEED-DATA-013 (clinic-public-fa-v1):
 * - valid JSON parseable by PHP (no UTF-8 BOM)
 * - specialists, services, mappings, and time_slots chunks present
 * - strictly ZERO patient or appointment schemas and ZERO real phone/email PII
 * - feature dependency "clinic.booking" gating verified with Carmilla_Importer dry-run
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$manifest_path = '/tmp/clinic-public-fa-v1.json';
if ( ! file_exists( $manifest_path ) ) {
	$manifest_path = '/var/www/html/wp-content/plugins/carmilla-bridge/seeds/clinic-public-fa-v1.json';
}

$passed = 0;
$failed = 0;

function seed013_assert( bool $cond, string $label ): void {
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

seed013_assert( is_array( $json ) && ( $json['pack_id'] ?? '' ) === 'clinic-public-fa-v1', 'Valid JSON with pack_id=clinic-public-fa-v1' );

$schemas = [];
$all_deps_clinic = true;
$has_patient_or_appt = false;
foreach ( ( $json['chunks'] ?? [] ) as $chunk ) {
	$schema = $chunk['schema'] ?? '';
	$data = $chunk['data'] ?? [];
	$schemas[ $schema ] = count( $data );
	if ( stripos( $schema, 'patient' ) !== false || stripos( $schema, 'appointment' ) !== false ) {
		$has_patient_or_appt = true;
	}
	if ( ! in_array( 'clinic.booking', (array) ( $chunk['dependencies'] ?? [] ), true ) ) {
		$all_deps_clinic = false;
	}
}

seed013_assert( ( $schemas['clinic_specialists'] ?? 0 ) > 0, 'clinic_specialists chunk non-empty (' . ( $schemas['clinic_specialists'] ?? 0 ) . ')' );
seed013_assert( ( $schemas['clinic_services'] ?? 0 ) > 0, 'clinic_services chunk non-empty (' . ( $schemas['clinic_services'] ?? 0 ) . ')' );
seed013_assert( ( $schemas['clinic_specialist_services'] ?? 0 ) > 0, 'clinic_specialist_services chunk non-empty (' . ( $schemas['clinic_specialist_services'] ?? 0 ) . ')' );
seed013_assert( ( $schemas['clinic_time_slots'] ?? 0 ) > 0, 'clinic_time_slots chunk non-empty (' . ( $schemas['clinic_time_slots'] ?? 0 ) . ')' );
seed013_assert( ! $has_patient_or_appt, 'Zero patient or appointment chunks bundled' );
seed013_assert( ! preg_match( '/09\d{9}/', (string) $raw ) && ! preg_match( '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', (string) $raw ), 'No real phone numbers or email addresses bundled' );
seed013_assert( $all_deps_clinic && count( $json['chunks'] ?? [] ) === 4, 'All 4 chunks declare clinic.booking dependency' );

$orig_state = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$enable_clinic = static function ( $features ) {
	$features[] = 'clinic.booking';
	return $features;
};
try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );
	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_path );
	$dry_off = $imp->process_import( true );
	seed013_assert(
		is_array( $dry_off ) && $dry_off['create'] === 0 && $dry_off['skip'] === 4,
		'With clinic.booking inactive, dry-run skips all 4 chunks (0/0/4/0)'
	);

	add_filter( 'carmilla_active_features', $enable_clinic );
	$dry_on = $imp->process_import( true );
	seed013_assert(
		is_array( $dry_on ) && $dry_on['create'] === 4 && $dry_on['skip'] === 0 && $dry_on['conflict'] === 0,
		'With clinic.booking active, dry-run previews create=4, skip=0, conflict=0'
	);
} finally {
	remove_filter( 'carmilla_active_features', $enable_clinic );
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
