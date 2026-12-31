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
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 12, CURLOPT_RETURNTRANSFER => true,
	] );
	if ( null !== $body ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, $body );
	}
	$r = json_decode( curl_exec( $c ), true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	if ( $expected !== $status ) { echo sanitize_key( $r["errorCode"] ?? $r["code"] ?? "" ), PHP_EOL; }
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
	$mine .= '/file';
	$admin .= '/file';
	$file = CARMILLA_CLINIC_PRIVATE_ROOT . '/attachment-' . get_current_blog_id() . '-' . $id . '-';
	$uploads = static function ( $text, $name = 'private.txt' ) {
		return [ 'file' => new CURLStringFile( $text, $name, 'application/octet-stream' ) ];
	};
	$allowed = $uploads( "allow\n" );
	check_role148( has_action( 'carmilla_expire_session_file' ), 'cleanup' );
	http148( $owner, $mine, 415, $uploads( "allow\n", 'test.pdf' ) );
	http148( $owner, $mine, 413, $uploads( str_repeat( 'a', 1048577 ) ) );
	http148( $owner, $mine, 422, $uploads( "deny\n" ) );
	http148( $owner, $mine, 503, $uploads( "unknown\n" ) );
	http148( $other, $mine, 404, $allowed );
	http148( $desk, $admin, 404, $allowed );
	$r = http148( $owner, $mine, 201, $allowed );
	check_role148( $r['expiresAt'] > time() && $r['expiresAt'] <= time() + 120 && 'text/plain' === $r['mime'] && count( $r ) === 2, 'receipt' );
	http148( $owner, $mine, 409, $allowed );
	http148( $owner, $mine, 404 );
	http148( $desk, $admin, 404 );
	http148( 1, $admin, 404 );
	check_role148( base64_encode( "allow\n" ) === http148( $staff, $admin, 200 )['base64'], 'therapist' );
	http148( $staff, $admin, 201, $allowed );
	check_role148( base64_encode( "allow\n" ) === http148( $owner, $mine, 200 )['base64'], 'patient' );
	http148( $other, $mine, 404 );
	update_post_meta( $id, 'cb_status', 'CANCELLED' );
	http148( $owner, $mine, 404 );
	update_post_meta( $id, 'cb_status', 'CONFIRMED' );
	if ( 'yes' === getenv( 'CLINIC_CLOCK_TEST' ) ) {
		$until = $r['expiresAt'] + 3;
		sleep( max( 0, $until - time() ) );
		http148( $staff, $admin, 404 );
		http148( $owner, $mine, 404 );
		clearstatcache();
		check_role148( ! file_exists( $file . 'patient' ) && ! file_exists( $file . 'therapist' ), 'real expiry' );
		echo "$count HTTP real clock expiry OK\n";
		return;
	}
	foreach ( [ 'patient', 'therapist' ] as $role ) {
		$path = $file . $role;
		wp_cache_delete( "alloptions", "options" );
		wp_cache_delete( "cron", "options" );
		check_role148( wp_next_scheduled( 'carmilla_expire_session_file', [ $id, $role ] ) > time(), 'scheduled' );
		do_action( 'carmilla_expire_session_file', $id, $role );
		check_role148( is_file( $path ), 'early cleanup' );
		file_put_contents( $path, wp_json_encode( [ 'expiresAt' => time() - 1 ] ) );
		if ( 'patient' === $role ) {
			http148( $staff, $admin, 404 );
		} else {
			do_action( 'carmilla_expire_session_file', $id, $role );
		}
		clearstatcache();
		check_role148( ! is_file( $path ), 'expiry' );
	}
	echo "$count HTTP uploads, scheduled cleanup, expiry OK\n";
} finally {
	foreach ( [ 'patient', 'therapist' ] as $role ) {
		wp_clear_scheduled_hook( 'carmilla_expire_session_file', [ $id, $role ] );
		if ( isset( $file ) ) {
			wp_delete_file( $file . $role );
		}
	}
	wp_set_current_user( 1 );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
	wp_delete_post( $id, true );
	wp_delete_post( $t, true );
}
