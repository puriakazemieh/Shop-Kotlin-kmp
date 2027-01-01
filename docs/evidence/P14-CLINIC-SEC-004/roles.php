<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function check_role14( $pass, $label ) {
	if ( ! $pass ) {
		throw new RuntimeException( $label );
	}
}
function user14( $role ) {
	$id = wp_insert_user( [ 'role' => $role, 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
	check_role14( is_int( $id ), 'user' );
	return $id;
}
function post14( $type ) {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Synthetic ' . wp_rand() ] );
	check_role14( $id > 0, 'post' );
	return $id;
}
function http14( $uid, $suffix, $expected, $body = null ) {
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
	check_role14( $expected === $status, "HTTP $status expected $expected at step $count" );
	++$count;
	return $r;
}
$count = 0;
$path = 'admin/therapists/appointments';
$claims = get_option( 'carmilla_license_claims' );
$features = get_option( 'cb_manifest_features' );
$users = [];
$posts = [];
try {
	$local = $claims;
	$local['skus'][] = 'sku_clinic_booking';
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true ] + $features );
	foreach ( [ 'subscriber', 'editor', 'shop_manager', 'carmilla_therapist', 'carmilla_reception', 'carmilla_supervisor' ] as $role ) {
		$users[ $role ] = user14( $role );
	}
	$staff = $users['carmilla_therapist'];
	$desk = $users['carmilla_reception'];
	$audit = $users['carmilla_supervisor'];
	$owner = $users['subscriber'];
	$profiles = [];
	$visits = [];
	foreach ( [ 0, 1 ] as $i ) {
		$posts[] = $profiles[] = $t = post14( 'cb_therapist' );
		$posts[] = $visits[] = $a = post14( 'cb_appointment' );
		update_post_meta( $a, 'cb_therapist_id', $t );
		update_post_meta( $a, 'cb_user_id', $owner );
		update_post_meta( $a, 'cb_slot', '2035-01-01T12:30' );
		update_post_meta( $a, 'cb_status', 'PENDING' );
		update_post_meta( $a, 'cb_notes', 'Synthetic private' );
		update_post_meta( $a, 'cb_video_url', 'https://example.invalid/room' );
	}
	[ $a, $other ] = $visits;
	$t = $profiles[0];
	http14( $owner, "clinic/appointments/$a/receipt", 200 );
	http14( $staff, "clinic/appointments/$a/receipt", 404 );
	http14( $desk, "clinic/appointments/$a/cancel", 404, [] );
	foreach ( [ $owner, $users['editor'], $users['shop_manager'] ] as $user ) {
		http14( $user, $path, 403 );
	}
	foreach ( [ 'therapist' => $staff, 'reception' => $desk, 'supervisor' => $audit ] as $scope => $user ) {
		check_role14( [] === http14( $user, $path, 200 ), 'unassigned' );
		update_post_meta( $t, '_carmilla_' . $scope . '_ids', [ $user ] );
		$list = http14( $user, $path, 200 );
		check_role14( [ $a ] === array_column( $list, 'id' ), 'assignment' );
		check_role14( ! isset( $list[0]['notes'], $list[0]['videoRoomUrl'] ) && empty( $list[0]['notes'] ) && empty( $list[0]['videoRoomUrl'] ) && ! $list[0]['canJoin'], 'private fields' );
		http14( $user, "$path/$other/confirm", 404, [] );
		http14( $user, "$path/$other/complete", 404, [] );
	}
	http14( $audit, "$path/$a/confirm", 404, [] );
	http14( $desk, "$path/$a/complete", 404, [] );
	http14( $desk, "$path/$a/confirm", 404, [ 'videoRoomUrl' => 'https://example.invalid/new' ] );
	http14( $desk, "$path/$a/confirm", 200, [] );
	http14( $staff, "$path/$a/complete", 200, [] );
	clean_post_cache( $a );
	check_role14( 'https://example.invalid/room' === get_post_meta( $a, 'cb_video_url', true ), 'link unchanged' );
	check_role14( 'COMPLETED' === get_post_meta( $a, 'cb_status', true ), 'status' );
	check_role14( 'PENDING' === get_post_meta( $other, 'cb_status', true ), 'other unchanged' );
	delete_post_meta( $t, '_carmilla_therapist_ids' );
	http14( $staff, "$path/$a/confirm", 404, [] );
	check_role14( [] === http14( $staff, $path, 200 ), 'revoked' );
	check_role14( in_array( $other, array_column( http14( 1, $path, 200 ), 'id' ), true ), 'administrator' );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => false ] + $features );
	http14( 1, $path, 403 );
	echo "$count HTTP role checks OK\n";
} finally {
	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
	foreach ( array_reverse( $posts ) as $id ) {
		wp_delete_post( $id, true );
	}
}
