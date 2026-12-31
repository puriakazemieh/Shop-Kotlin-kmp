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
function web140( $cookie, $url, $status, $post = null ) {
	global $count;
	check_role148( str_starts_with( $url, 'http://localhost/' ), 'local only' );
	$c = curl_init( $url );
	curl_setopt_array( $c, [
		CURLOPT_COOKIE => $cookie, CURLOPT_TIMEOUT => 10,
		CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
	] );
	if ( null !== $post ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, http_build_query( $post ) );
	}
	$response = curl_exec( $c );
	$actual = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check_role148( $actual === $status, "step $count HTTP $actual expected $status" );
	++$count;
	if ( 303 === $status ) {
		check_role148( str_contains( $response, 'Location: https://meet.example.invalid/access/' )
			&& stripos( $response, 'Referrer-Policy: no-referrer' ) !== false, 'redirect' );
	} else {
		check_role148( ! str_contains( $response, 'meet.example.invalid' ) && ! str_contains( $response, 'example.invalid/permanent' ), 'no link' );
	}
	return substr( $response, curl_getinfo( $c, CURLINFO_HEADER_SIZE ) );
}
$page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => wp_generate_uuid4(), 'post_content' => '[carmilla_my_appointments]' ] );
$url = get_permalink( $page );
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
	$cookie = LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $owner, time() + 120, 'logged_in' );
	$action = 'carmilla_join_session';
	check_role148( ! str_contains( web140( $cookie, $url, 200 ), $action ), 'no adapter' );
	update_option( 'carmilla_test_meeting', 'ok' );
	$doc = new DOMDocument();
	@$doc->loadHTML( web140( $cookie, $url, 200 ) );
	$forms = ( new DOMXPath( $doc ) )->query( '//form[input[@value="carmilla_join_session"]]' );
	check_role148( 1 === $forms->length, 'one form' );
	$form = $forms->item( 0 );
	$target = $form->getAttribute( 'action' );
	$data = [];
	foreach ( $form->getElementsByTagName( 'input' ) as $input ) {
		$data[ $input->getAttribute( 'name' ) ] = $input->getAttribute( 'value' );
	}
	check_role148( $id === (int) $data['appointment'] && $data['_wpnonce'], 'appointment' );
	web140( $cookie, $target, 303, $data );
	web140( $cookie, $target, 403, [ '_wpnonce' => 'invalid' ] + $data );
	update_post_meta( $id, 'cb_status', 'CANCELLED' );
	web140( $cookie, $target, 403, $data );
	update_post_meta( $id, 'cb_status', 'CONFIRMED' );
	array_pop( $local['skus'] );
	update_option( 'carmilla_license_claims', $local );
	check_role148( ! str_contains( web140( $cookie, $url, 200 ), $action ), 'booking only' );
	web140( $cookie, $target, 403, $data );
	echo "$count appointment page and form checks passed\n";
} finally {
	wp_delete_post( $page, true );
	wp_set_current_user( 1 );
	delete_option( 'carmilla_test_meeting' );
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $features );
	wp_delete_post( $id, true );
	wp_delete_post( $t, true );
}
