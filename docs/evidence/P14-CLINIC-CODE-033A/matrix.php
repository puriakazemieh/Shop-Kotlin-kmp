<?php
if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function verify33( $pass, $label ) {
	if ( ! $pass ) {
		throw new RuntimeException( $label );
	}
}
$count = 0;
function read33( $route, $expected ) {
	global $count;
	$c = curl_init( 'http://127.0.0.1/?rest_route=/carmilla/v1/api/' . $route );
	curl_setopt_array( $c, [
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 15, CURLOPT_RETURNTRANSFER => true,
	] );
	$data = json_decode( curl_exec( $c ), true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	verify33( $expected === $status && is_array( $data ), "step $count expected $expected got $status" );
	++$count;
	return $data;
}
$claims = get_option( 'carmilla_license_claims' );
$settings = get_option( 'cb_manifest_features' );
$full = 'full' === $argv[1];
$user = wp_insert_user( [ 'role' => 'subscriber', 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
wp_set_current_user( $user );
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $user, time() + 120, 'logged_in' );
$slug = 'qa-' . wp_rand();
$t = wp_insert_post( [ 'post_type' => 'cb_therapist', 'post_title' => $slug, 'post_name' => $slug, 'post_status' => 'publish' ] );
update_post_meta( $t, 'cb_slots', '2036-12-21T09:00' );
$a = wp_insert_post( [ 'post_type' => 'cb_appointment', 'post_status' => 'publish', 'post_title' => 'Synthetic' ] );
foreach ( [ 'cb_therapist_id' => $t, 'cb_user_id' => $user, 'cb_slot' => '2036-12-23T09:00', 'cb_status' => 'CONFIRMED', 'cb_notes' => 'private', 'cb_video_url' => 'https://example.invalid/room' ] as $key => $value ) {
	update_post_meta( $a, $key, $value );
}
try {
	foreach ( [
		[ [], false, false, false, false ],
		[ [ 'therapists' ], true, false, false, false ],
		[ [ 'booking' ], true, true, false, false ],
		[ [ 'consultation' ], false, false, false, false ],
		[ [ 'booking', 'consultation' ], true, true, true, false ],
		[ [ 'booking', 'consultation', 'records' ], true, true, true, true ],
	] as [ $addons, $listed, $booking, $session, $records ] ) {
		$local = $claims;
		$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base' ];
		foreach ( $addons as $addon ) {
			$local['skus'][] = 'sku_clinic_' . $addon;
		}
		update_option( 'carmilla_license_claims', $local );
		update_option( 'cb_manifest_features', [ 'clinic.booking' => true, 'clinic.therapists' => true, 'clinic.consultation' => true, 'clinic.records' => true ] );
		$bookable = $full && $booking;
		$detail = read33( "therapists/$slug", $listed ? 200 : 403 );
		if ( $listed ) {
			verify33( $t === $detail['id'] && $bookable === ! empty( $detail['slots'] ), 'directory' );
		}
		$mine = read33( 'clinic/my-appointments', $bookable ? 200 : 403 );
		if ( $bookable ) {
			verify33( [ $a ] === array_column( $mine, 'id' ), 'mine' );
			verify33( $records === ! empty( $mine[0]['notes'] ), 'notes' );
			verify33( $session === ! empty( $mine[0]['videoRoomUrl'] ) && $session === $mine[0]['canJoin'], 'link' );
		}
	}
	echo "$count HTTP checks OK\n";
} finally {
	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
	wp_delete_post( $a, true );
	wp_delete_post( $t, true );
}
