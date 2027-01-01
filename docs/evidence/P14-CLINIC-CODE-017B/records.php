<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function check_role148( $pass, $label ) {
	if ( ! $pass ) {
		throw new RuntimeException( $label );
	}
}
function user148( $role ) {
	$id = wp_insert_user( [ 'role' => $role, 'user_email' => wp_generate_uuid4() . '@example.invalid', 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
	check_role148( is_int( $id ), 'user' );
	return $id;
}
function post148( $type ) {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Synthetic ' . wp_rand() ] );
	check_role148( $id > 0, 'post' );
	return $id;
}
function http148( $uid, $suffix, $expected, $body = null ) {
	global $count;
	wp_set_current_user( $uid );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $uid, time() + 120, 'logged_in' );
	$c = curl_init( 'http://127.0.0.1:8190/wp-json/carmilla/v1/api/' . $suffix );
	curl_setopt_array( $c, [
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'Content-Type: application/json', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 12, CURLOPT_RETURNTRANSFER => true,
	] );
	if ( null !== $body ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, wp_json_encode( $body ) );
	}
	$r = json_decode( curl_exec( $c ), true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check_role148( in_array( $status, (array) $expected, true ), "HTTP $status unexpected at step $count" );
	++$count;
	return $r;
}
$count = 0;
$claims = get_option( 'carmilla_license_claims' );
$features = get_option( 'cb_manifest_features' );
$t = post148( 'cb_therapist' );
$id = post148( 'cb_appointment' );
try {
	$local = $claims;
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking', 'sku_clinic_consultation', 'sku_clinic_records' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.consultation' => true, 'clinic.records' => true ] );
	$owner = user148( 'subscriber' );
	$other = user148( 'subscriber' );
	$staff = user148( 'carmilla_therapist' );
	$desk = user148( 'carmilla_reception' );
	update_post_meta( $t, '_carmilla_therapist_ids', [ $staff, $desk ] );
	update_post_meta( $t, 'cb_timezone', 'UTC' );
	update_post_meta( $id, 'cb_therapist_id', $t );
	update_post_meta( $id, 'cb_user_id', $owner );
	update_post_meta( $id, 'cb_status', 'CONFIRMED' );
	update_post_meta( $id, 'cb_slot', gmdate( 'Y-m-d\TH:i', time() - 60 ) );
	wp_update_post( [ 'ID' => $id, 'post_author' => $owner ] );
	$journal = 'clinic/journal';
	$path = "admin/therapists/$t/patients/$owner";
	$mine = http148( $owner, $journal, 201, [ 'content' => 'private' ] );
	check_role148( empty( $mine['sharedWithTherapistId'] ), 'private' );
	$entry = [ 'content' => 'shared', 'sharedWithTherapistId' => $t ];
	http148( $owner, $journal, 403, $entry );
	$entry['shareConsent'] = true;
	http148( $other, $journal, 403, $entry );
	http148( $owner, $journal, 201, $entry );
	check_role148( [] === http148( $other, $journal, 200 ), 'other' );
	foreach ( [ $desk, 1, user148( 'carmilla_therapist' ) ] as $actor ) {
		http148( $actor, "$path/journal", 403 );
		http148( $actor, "$path/homework", 403, [ 'title' => 'blocked' ] );
	}
	$visible = http148( $staff, "$path/journal", 200 );
	check_role148( [ 'shared' ] === array_column( $visible, 'content' ), 'scope' );
	$hw = http148( $staff, "$path/homework", 201, [ 'title' => 'synthetic' ] );
	$hid = $hw['id'];
	http148( $other, "clinic/homework/$hid/complete", 404, [] );
	http148( $owner, "clinic/homework/$hid/complete", 200, [] );
	$list = http148( $staff, "$path/homework", 200 );
	check_role148( 'COMPLETED' === $list[0]['status'], 'completed' );
	http148( $owner, 'clinic/mood-checkins', 201, [ 'moodScore' => 4 ] );
	check_role148( [] === http148( $other, 'clinic/mood-checkins', 200 ), 'mood' );
	update_post_meta( $id, 'cb_status', 'CANCELLED' );
	http148( $staff, "$path/journal", 403 );
	http148( $staff, "$path/homework", 403 );
	echo "$count HTTP checks OK\n";
} finally {
	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
	wp_delete_post( $id, true );
	wp_delete_post( $t, true );
}
