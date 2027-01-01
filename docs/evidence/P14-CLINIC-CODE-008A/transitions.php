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
$table = $wpdb->prefix . 'cb_bookings';
$ids = [];
$t = post148( 'cb_therapist' );
try {
	$local = $claims;
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true ] );
	$owner = user148( 'subscriber' );
	$desk = user148( 'carmilla_reception' );
	$staff = user148( 'carmilla_therapist' );
	update_post_meta( $t, '_carmilla_reception_ids', [ $desk ] );
	update_post_meta( $t, '_carmilla_therapist_ids', [ $staff ] );
	update_post_meta( $t, 'cb_slots', "2036-01-01T09:00\n2036-01-02T09:00\n2036-01-03T09:00" );
	$book = 'clinic/appointments';
	$admin = 'admin/therapists/appointments';
	foreach ( [ 0, 1, 2 ] as $i ) {
		$ids[] = http148( $owner, $book, 201, [ 'slotId' => $t * 100000 + $i ] )['id'];
	}
	[ $a, $b, $c ] = $ids;
	delete_post_meta( $a, 'cb_status' );
	http148( 1, "$admin/$a/confirm", 409, [] );
	update_post_meta( $a, 'cb_status', 'PENDING' );
	http148( 1, "$admin/$a/complete", 409, [] );
	http148( $desk, "$admin/$a/confirm", 200, [] );
	http148( 1, "$admin/$a/confirm", 409, [] );
	http148( $desk, "$admin/$a/no-show", 404, [] );
	http148( $staff, "$admin/$a/no-show", 409, [] );
	http148( $staff, "$admin/$a/complete", 200, [] );
	http148( $staff, "$admin/$a/complete", 409, [] );
	http148( $owner, "$book/$a/cancel", 409, [] );
	http148( 1, "$admin/$a/confirm", 409, [] );
	http148( $owner, "$book/$b/cancel", 200, [] );
	http148( $owner, "$book/$b/cancel", 200, [] );
	http148( 1, "$admin/$b/confirm", 409, [] );
	http148( $desk, "$admin/$c/confirm", 200, [] );
	update_post_meta( $c, 'cb_slot', '2020-01-03T09:00' );
	$wpdb->update( $table, [ 'slot_time' => '2020-01-03T09:00' ], [ 'appointment_id' => $c ] );
	http148( $staff, "$admin/$c/no-show", 200, [] );
	http148( $staff, "$admin/$c/no-show", 409, [] );
	http148( $staff, "$admin/$c/complete", 409, [] );
	http148( $owner, "$book/$c/cancel", 409, [] );
	foreach ( [ $a => 'COMPLETED', $b => 'CANCELLED', $c => 'NO_SHOW' ] as $id => $expected ) {
		clean_post_cache( $id );
		check_role148( $expected === get_post_meta( $id, 'cb_status', true ), 'durable state' );
	}
	check_role148( 2 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE therapist_id=%d', $table, $t ) ), 'lock count' );
	echo "$count HTTP transitions OK\n";
} finally {
	wp_set_current_user( 1 );
	$wpdb->delete( $table, [ 'therapist_id' => $t ] );
	foreach ( array_merge( $ids, [ $t ] ) as $id ) {
		wp_delete_post( $id, true );
	}
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
}
