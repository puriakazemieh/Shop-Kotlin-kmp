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
	$private = wp_generate_uuid4();
	$public = wp_generate_uuid4();
	update_post_meta( $id, 'cb_notes_list', [ [ 'note' => $private ] ] );
	update_post_meta( $id, 'cb_notes', $public );
	wp_set_current_user( 1 );
	require_once ABSPATH . 'wp-admin/includes/export.php';
	ob_start();
	// WordPress changes the global $id during export.
	$saved_id = $id;
	export_wp( [ 'content' => 'all' ] );
	$id = $saved_id;
	$xml = ob_get_clean();
	check_role148( post_type_exists( 'cb_appointment' ) && ! get_post_type_object( 'cb_appointment' )->can_export, 'native export' );
	check_role148( str_contains( $xml, '<rss' ) && ! str_contains( $xml, $private ) && ! str_contains( $xml, $public ), 'WXR' );
	check_role148( is_protected_meta( 'cb_notes_list', 'post' ) && is_protected_meta( 'cb_notes', 'post' ), 'protected' );
	$export = wp_json_encode( \Carmilla\Core\Privacy\PrivacyManager::export_user_data( get_userdata( $owner )->user_email ) );
	check_role148( str_contains( $export, 'carmilla-booking-' . $id ) && ! str_contains( $export, $private ) && ! str_contains( $export, $public ), 'personal export' );
	$mine = http148( $owner, 'clinic/my-appointments', 200 );
	check_role148( $mine[0]['notes'] === $public && ! str_contains( wp_json_encode( $mine ), $private ), 'owner' );
	$res = [ http148( $other, 'clinic/my-appointments', 200 ) ];
	foreach ( [ $staff, 1 ] as $u ) {
		$res[] = http148( $u, 'admin/therapists/appointments', 200 );
	}
	foreach ( [ $owner, $staff, $desk, 1 ] as $u ) {
		$res[] = http148( $u, "admin/therapists/appointments/$id/notes", [ 403, 404 ] );
	}
	check_role148( ! str_contains( wp_json_encode( $res ), $private ) && ! str_contains( wp_json_encode( $res ), $public ), 'list isolation' );
	update_post_meta( $id, 'cb_notes', [ 'note' => $private ] );
	check_role148( empty( http148( $owner, 'clinic/my-appointments', 200 )[0]['notes'] ), 'structured legacy note' );
	echo "$count HTTP checks, WXR, privacy export, protected meta OK\n";
} finally {
	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
	wp_delete_post( $id, true );
	wp_delete_post( $t, true );
}
