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
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.consultation' => true, 'clinic.messaging' => true ] );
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
	$mine = "clinic/therapists/$t/messages";
	$admin = "admin/therapists/$t/patients/$owner/messages";
	$status = "clinic/therapists/$t/messaging-status";
	$body = [ 'body' => 'Synthetic' ];
	$file = CARMILLA_CLINIC_PRIVATE_ROOT . '/messages-' . get_current_blog_id() . '-' . $id;
	check_role148( http148( $owner, $status, 200 )['active'], 'status' );
	check_role148( [] === http148( $owner, $mine, 200 ), 'empty' );
	check_role148( 'PATIENT' === http148( $owner, $mine, 201, $body )['senderType'], 'patient' );
	check_role148( 'THERAPIST' === http148( $staff, $admin, 201, $body )['senderType'], 'therapist' );
	$rows = http148( $owner, $mine, 200 );
	check_role148( 2 === count( $rows ) && $rows === http148( $staff, $admin, 200 ), 'shared' );
	check_role148( ! get_comments( [ 'post_id' => $t, 'type' => 'cb_msg' ] ), 'comment leakage' );
	http148( $owner, $mine, 400, [ 'body' => str_repeat( 'a', 4097 ) ] );
	http148( $owner, $mine, 400, $body + [ 'fileUrl' => 'foreign' ] );
	http148( $other, $mine, 404 );
	http148( $other, $mine, 404, $body );
	foreach ( [ $owner, $desk, 1 ] as $u ) {
		http148( $u, $admin, 404 );
		http148( $u, $admin, 404, $body );
	}
	mkdir( $file . '/busy', 0700 );
	http148( $owner, $mine, 409, $body );
	rmdir( $file . '/busy' );
	for ( $seq = 3; $seq <= 200; ++$seq ) {
		file_put_contents( $file . '/' . $seq . '.json', wp_json_encode( [ 'id' => $seq ] ) );
	}
	http148( $owner, $mine, 429, $body );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.consultation' => true, 'clinic.messaging' => false ] );
	http148( $owner, $mine, 403 );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.consultation' => true, 'clinic.messaging' => true ] );
	delete_post_meta( $t, '_carmilla_therapist_ids' );
	http148( $staff, $admin, 404 );
	update_post_meta( $id, 'cb_status', 'CANCELLED' );
	http148( $owner, $mine, 404 );
	update_post_meta( $id, 'cb_status', 'CONFIRMED' );
	update_post_meta( $id, 'cb_slot', gmdate( 'Y-m-d\TH:i', time() - 86400 ) );
	http148( $owner, $mine, 404 );
	array_pop( $local['skus'] );
	update_option( 'carmilla_license_claims', $local );
	http148( $owner, $mine, 403 );
	echo "$count private messaging checks OK\n";
} finally {
	if ( isset( $file ) ) {
		foreach ( glob( $file . '/*.json' ) as $entry ) {
			wp_delete_file( $entry );
		}
		if ( is_dir( $file ) ) {
			rmdir( $file );
		}
	}

	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
	wp_delete_post( $id, true );
	wp_delete_post( $t, true );
}
