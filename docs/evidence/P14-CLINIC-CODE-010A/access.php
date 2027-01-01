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
	$id = wp_insert_user( [ 'role' => $role, 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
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
	check_role148( $expected === $status, "HTTP $status expected $expected at step $count" );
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
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking', 'sku_clinic_consultation' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.consultation' => true ] );
	$owner = user148( 'subscriber' );
	$other = user148( 'subscriber' );
	$staff = user148( 'carmilla_therapist' );
	$desk = user148( 'carmilla_reception' );
	update_post_meta( $t, '_carmilla_therapist_ids', [ $staff, $desk ] );
	update_post_meta( $t, 'cb_timezone', 'UTC' );
	update_post_meta( $id, 'cb_therapist_id', $t );
	update_post_meta( $id, 'cb_user_id', $owner );
	update_post_meta( $id, 'cb_status', 'CONFIRMED' );
	update_post_meta( $id, 'cb_video_url', 'https://example.invalid/permanent' );
	$active = gmdate( 'Y-m-d\TH:i', time() - 60 );
	update_post_meta( $id, 'cb_slot', $active );
	$list = 'clinic/my-appointments';
	$path = "clinic/appointments/$id/join";
	delete_option( 'carmilla_test_meeting' );
	$r = http148( $owner, $list, 200 )[0];
	check_role148( empty( $r['videoRoomUrl'] ) && empty( $r['canJoin'] ), 'static link leakage' );
	http148( $owner, $path, 404, [] );
	update_option( 'carmilla_test_meeting', 'ok' );
	$r = http148( $owner, $list, 200 )[0];
	check_role148( empty( $r['videoRoomUrl'] ) && true === $r['canJoin'], 'availability without link' );
	foreach ( [ $owner, $staff ] as $user ) {
		$grant = http148( $user, $path, 200, [ 'recording' => true ] );
		check_role148( false === $grant['recording'] && $grant['expiresAt'] <= time() + 120 && $grant['expiresAt'] > time(), 'lifetime' );
		check_role148( str_starts_with( $grant['url'], 'https://meet.example.invalid/access/' ), 'origin' );
	}
	foreach ( [ 1, $other, $desk ] as $user ) {
		http148( $user, $path, 404, [] );
	}
	delete_post_meta( $t, '_carmilla_therapist_ids' );
	http148( $staff, $path, 404, [] );
	foreach ( [ 'foreign', 'expired', 'long', 'record', 'failure' ] as $mode ) {
		update_option( 'carmilla_test_meeting', $mode );
		http148( $owner, $path, 404, [] );
	}
	update_option( 'carmilla_test_meeting', 'ok' );
	foreach ( [ -86400, 86400 ] as $delta ) {
		update_post_meta( $id, 'cb_slot', gmdate( 'Y-m-d\TH:i', time() + $delta ) );
		http148( $owner, $path, 404, [] );
	}
	update_post_meta( $id, 'cb_slot', $active );
	update_post_meta( $id, 'cb_status', 'CANCELLED' );
	http148( $owner, $path, 404, [] );
	update_post_meta( $id, 'cb_status', 'CONFIRMED' );
	update_post_meta( $t, 'cb_mode', 'IN_PERSON' );
	http148( $owner, $path, 404, [] );
	update_post_meta( $t, 'cb_mode', 'ONLINE' );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.consultation' => false ] );
	http148( $owner, $path, 403, [] );
	check_role148( empty( http148( $owner, $list, 200 )[0]['canJoin'] ), 'disabled' );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.consultation' => true ] );
	array_pop( $local['skus'] );
	update_option( 'carmilla_license_claims', $local );
	http148( $owner, $path, 403, [] );
	echo "$count HTTP meeting checks OK\n";
} finally {
	wp_set_current_user( 1 );
	delete_option( 'carmilla_test_meeting' );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
	wp_delete_post( $id, true );
	wp_delete_post( $t, true );
}
