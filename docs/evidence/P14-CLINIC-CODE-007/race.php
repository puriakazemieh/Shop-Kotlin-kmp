<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function verify147( $ok, $reason ) {
	if ( ! $ok ) {
		throw new RuntimeException( $reason );
	}
}
function send147( $uid, $route, $args, $parallel = 1 ) {
	wp_set_current_user( $uid );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $uid, time() + 180, 'logged_in' );
	$opts = [
		CURLOPT_HTTPHEADER => [ 'Content-Type: application/json', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 120, CURLOPT_RETURNTRANSFER => true,
	];
	if ( null !== $args ) {
		$opts[ CURLOPT_POSTFIELDS ] = wp_json_encode( $args );
	}
	$multi = curl_multi_init();
	$handles = [];
	for ( $i = 0; $i < $parallel; ++$i ) {
		$c = curl_init( 'http://localhost/?rest_route=/carmilla/v1/api/' . $route );
		curl_setopt_array( $c, $opts );
		$handles[] = $c;
		curl_multi_add_handle( $multi, $c );
	}
	do {
		verify147( CURLM_OK === curl_multi_exec( $multi, $running ), 'curl' );
		if ( $running ) {
			curl_multi_select( $multi, 0.1 );
		}
	} while ( $running );
	$out = [];
	foreach ( $handles as $c ) {
		$out[] = [ curl_getinfo( $c, CURLINFO_HTTP_CODE ), json_decode( curl_multi_getcontent( $c ), true ) ];
		curl_multi_remove_handle( $multi, $c );
	}
	curl_multi_close( $multi );
	return 1 === $parallel ? $out[0] : $out;
}
$settings = get_option( 'cb_manifest_features' );
$claims = get_option( 'carmilla_license_claims' );
$slug = 'race-' . wp_rand();
$book = 'clinic/appointments';
$hold = 'clinic/holds';
$table = $wpdb->prefix . 'cb_bookings';
$tid = wp_insert_post( [ 'post_title' => 'Synthetic', 'post_type' => 'cb_therapist', 'post_status' => 'publish', 'post_name' => $slug ] );
verify147( $tid > 0, 'fixture' );
update_post_meta( $tid, 'cb_slots', "2036-05-01T08:00\n2036-05-02T09:00\n2036-05-03T10:00" );
try {
	$local = $claims;
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', [ 'clinic.therapists' => true, 'clinic.booking' => true ] );
	foreach ( [ 'owner', 'other' ] as $role ) {
		$users[ $role ] = wp_insert_user( [ 'role' => 'subscriber', 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
	}
	[ 'owner' => $a, 'other' => $b ] = $users;
	$slot = [ 'slotId' => $tid * 100000 ];
	[ $code, $h ] = send147( $a, $hold, $slot );
	verify147( 201 === $code && ! empty( $h['holdId'] ) && $h['expiresAt'] > time(), "hold $code" );
	wp_cache_delete( "alloptions", "options" );
	wp_cache_delete( "cron", "options" );
	verify147( false !== wp_next_scheduled( 'carmilla_expire_slot_hold', [ $h['holdId'] ] ), 'cleanup scheduled' );
	do_action( 'carmilla_expire_slot_hold', $h['holdId'] );
	verify147( false !== get_metadata_by_mid( 'post', $h['holdId'] ), 'early cleanup' );
	verify147( 409 === send147( $a, $hold, [ 'slotId' => $slot['slotId'] + 1 ] )[0], 'hold quota' );
	$token = [ 'holdId' => $h['holdId'] ];
	verify147( 2 === count( send147( $b, "therapists/$slug", null )[1]['slots'] ), 'visibility' );
	verify147( 409 === send147( $b, $hold, $slot )[0], 'duplicate hold' );
	verify147( 409 === send147( $b, $book, $slot + $token )[0], 'owner' );
	verify147( 409 === send147( $b, $book, [ 'therapistId' => $tid, 'slot' => '2036-05-01T08:00' ] )[0], 'theme conflict' );
	verify147( 201 === send147( $a, $book, $slot + $token )[0], 'claim' );
	verify147( 409 === send147( $a, $book, $slot + $token )[0], 'replay' );
	++$slot['slotId'];
	[ $code, $h ] = send147( $a, $hold, $slot );
	verify147( 201 === $code, 'hold 2' );
	$meta = get_metadata_by_mid( 'post', $h['holdId'] );
	$value = json_decode( $meta->meta_value, true );
	$value['until'] = time() - 1;
	verify147( update_metadata_by_mid( 'post', $h['holdId'], wp_json_encode( $value ) ), 'age synthetic hold' );
	verify147( 2 === count( send147( $b, "therapists/$slug", null )[1]['slots'] ), 'expired visibility' );
	verify147( 409 === send147( $a, $book, $slot + [ 'holdId' => $h['holdId'] ] )[0], 'stale hold' );
	do_action( 'carmilla_expire_slot_hold', $h['holdId'] );
	verify147( false === get_metadata_by_mid( 'post', $h['holdId'] ), 'expired cleanup' );
	verify147( 201 === send147( $b, $book, $slot )[0], 'expired release' );
	++$slot['slotId'];
	foreach ( [ false, true ] as $enabled ) {
		update_option( 'cb_manifest_features', [ 'clinic.booking' => $enabled ] );
		if ( $enabled ) {
			update_option( 'carmilla_license_claims', [ 'skus' => [ 'sku_plugin_base', 'sku_theme_base' ] ] + $local );
		}
		foreach ( [ $hold, $book ] as $path ) {
			verify147( 403 === send147( $a, $path, $slot )[0], 'disabled' );
		}
	}
	update_option( 'carmilla_license_claims', $local );
	$results = send147( $a, $book, $slot, 100 );
	$codes = array_count_values( array_column( $results, 0 ) );
	echo wp_json_encode( $codes ) . PHP_EOL;
	verify147( 1 === ( $codes[201] ?? 0 ) && 99 === ( $codes[409] ?? 0 ), 'parallel' );
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT appointment_id FROM %i WHERE therapist_id=%d', $table, $tid ) );
	verify147( 3 === count( array_unique( $ids ) ) && 3 === count( $ids ), 'locks' );
	verify147( 3 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE meta_key='cb_therapist_id' AND meta_value=%s", $wpdb->postmeta, $tid ) ), 'appointments' );
	echo "holds, expiry, permissions and concurrency OK\n";
} finally {
	wp_set_current_user( 1 );
	foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT appointment_id FROM %i WHERE therapist_id=%d', $table, $tid ) ) as $id ) {
		if ( (int) get_post_meta( $id, 'cb_therapist_id', true ) === $tid ) {
			wp_delete_post( $id, true );
		}
	}
	$wpdb->delete( $table, [ 'therapist_id' => $tid ] );
	wp_delete_post( $tid, true );
	update_option( 'cb_manifest_features', $settings );
	update_option( 'carmilla_license_claims', $claims );
}
