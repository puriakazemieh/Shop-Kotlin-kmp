<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function check_role1481( $pass, $label ) {
	if ( ! $pass ) {
		throw new RuntimeException( $label );
	}
}
function user1481( $role ) {
	$id = wp_insert_user( [ 'role' => $role, 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
	check_role1481( is_int( $id ), 'user' );
	return $id;
}
function post1481( $type ) {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Synthetic ' . wp_rand() ] );
	check_role1481( $id > 0, 'post' );
	return $id;
}
function http1481( $uid, $suffix, $expected, $body = null ) {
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
	check_role1481( $expected === $status, "HTTP $status expected $expected at step $count" );
	++$count;
	return $r;
}
$count = 0;
$claims = get_option( 'carmilla_license_claims' );
$features = get_option( 'cb_manifest_features' );
$table = $wpdb->prefix . 'cb_bookings';
$ids = [];
$t = post1481( 'cb_therapist' );
try {
	$local = $claims;
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.booking' => true ] );
	$owner = user1481( 'subscriber' );
	$desk = user1481( 'carmilla_reception' );
	$staff = user1481( 'carmilla_therapist' );
	update_post_meta( $t, '_carmilla_reception_ids', [ $desk ] );
	update_post_meta( $t, '_carmilla_therapist_ids', [ $staff ] );
	update_post_meta( $t, 'cb_slots', "2036-01-01T09:00\n2036-01-02T09:00\n2036-01-03T09:00" );
	$book = 'clinic/appointments';
	$admin = 'admin/therapists/appointments';
	foreach ( [ 0, 1, 2 ] as $i ) {
		$ids[] = http1481( $owner, $book, 201, [ 'slotId' => $t * 100000 + $i ] )['id'];
	}
	[ $a, $b, $c ] = $ids;
	$original = '2036-01-01T09:00';
	$new = '2036-01-04T09:00';
	update_post_meta( $t, 'cb_slots', get_post_meta( $t, 'cb_slots', true ) . "\n$new\n2036-01-05T09:00" );
	$path = "$book/$a/reschedule";
	$input = [ 'previousSlot' => $original, 'slotId' => $t * 100000 + 3 ];
	http1481( 1, "$admin/$a/confirm", 200, [] );
	update_post_meta( $a, 'cb_video_url', 'https://example.invalid/room' );
	http1481( $staff, $path, 404, $input );
	http1481( $owner, $path, 409, [ 'slotId' => $t * 100000 + 1 ] + $input );
	$held = [ 'slotId' => $t * 100000 + 4 ];
	http1481( $staff, 'clinic/holds', 201, $held );
	http1481( $owner, $path, 409, $held + $input );
	http1481( $owner, $path, 409, [ 'previousSlot' => 'stale' ] + $input );
	$locked = static function () use ( $wpdb, $table, $a ) {
		return $wpdb->get_col( $wpdb->prepare( 'SELECT slot_time FROM %i WHERE appointment_id=%d', $table, $a ) );
	};
	check_role1481( [ $original ] === $locked(), 'prior lock' );
	// Simulate a local metadata failure after the slot lock has been moved.
	\Carmilla_Kernel::resolve_features();
	$refuse = static function ( $pre, $id, $key ) use ( $a ) {
		return $id === $a && 'cb_slot' === $key ? false : $pre;
	};
	add_filter( 'update_post_metadata', $refuse, 10, 3 );
	$failed = \Carmilla\Core\Clinic\AppointmentBookingService::book( $owner, $input, false, $a );
	remove_filter( 'update_post_metadata', $refuse, 10 );
	check_role1481( is_wp_error( $failed ) && 'BOOKING_UNAVAILABLE' === $failed->get_error_code(), 'fault injected' );
	check_role1481( [ $original ] === $locked() && $original === get_post_meta( $a, 'cb_slot', true ), 'rollback' );
	$result = http1481( $owner, $path, 200, $input );
	check_role1481( $a === $result['id'] && $new === $result['slot'] && 'PENDING' === $result['status'], 'new time' );
	check_role1481( [ $new ] === $locked(), 'new lock' );
	clean_post_cache( $a );
	check_role1481( ! get_post_meta( $a, 'cb_video_url', true ), 'old meeting link' );
	http1481( $owner, $path, 409, $input );
	http1481( $owner, $path, 409, [ 'previousSlot' => $new ] + $input );
	$ids[] = http1481( $owner, $book, 201, [ 'slotId' => $t * 100000 ] )['id'];
	http1481( $owner, "$book/$a/cancel", 200, [] );
	http1481( $owner, $path, 409, [ 'previousSlot' => $new ] + $input );
	check_role1481( [] === $locked(), 'cancelled' );
	echo "$count HTTP rescheduling checks OK\n";
} finally {
	wp_set_current_user( 1 );
	$wpdb->delete( $table, [ 'therapist_id' => $t ] );
	foreach ( array_merge( $ids, [ $t ] ) as $id ) {
		wp_delete_post( $id, true );
	}
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
}
