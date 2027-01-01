<?php
if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$claims = get_option( 'carmilla_license_claims' );
$settings = get_option( 'cb_manifest_features' );
$level = (int) $argv[1];
$mode = $argv[2];
$flags = [ 'clinic.therapists' => true, 'clinic.booking' => $level >= 2, 'clinic.consultation' => $level >= 3, 'clinic.records' => $level >= 4, 'psych.tests' => false ];
$slug = 'demo-' . wp_rand();
$t = wp_insert_post( [ 'post_type' => 'cb_therapist', 'post_title' => $slug, 'post_name' => $slug, 'post_status' => 'publish' ] );
update_post_meta( $t, 'cb_slots', '2036-12-21T09:00' );
$page = wp_insert_post( [ 'post_type' => 'page', 'post_title' => 'Demo', 'post_status' => 'publish',
	'post_content' => "[carmilla_therapist id=$t] [carmilla_booking therapist_id=$t]" ] );
try {
	$local = $claims;
	$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_clinic_booking', 'sku_clinic_consultation', 'sku_clinic_records', 'sku_psych' ];
	update_option( 'carmilla_license_claims', $local );
	update_option( 'cb_manifest_features', array_fill_keys( array_keys( $flags ), true ) );
	$api = 'http://localhost/?rest_route=/carmilla/v1/';
	$manifest = json_decode( file_get_contents( $api . 'client-manifest' ), true );
	foreach ( $flags as $id => $expected ) {
		if ( ( $manifest['features'][ $id ] ?? null ) !== $expected ) {
			throw new RuntimeException( "$mode $level manifest $id" );
		}
	}
	$detail = json_decode( file_get_contents( $api . "api/therapists/$slug" ), true );
	if ( $t !== $detail['id'] || ( $level >= 2 ) !== ! empty( $detail['slots'] ) ) {
		throw new RuntimeException( "$mode $level API" );
	}
	$query = 'plugin' === $mode ? "page_id=$page" : "post_type=cb_therapist&p=$t";
	$html = file_get_contents( "http://localhost/?$query" );
	$doc = new DOMDocument();
	$doc->loadHTML( $html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET );
	$xpath = new DOMXPath( $doc );
	$selector = 'plugin' === $mode ? '//section[@data-carmilla-surface="booking-form"]//form' : '//h2[contains(., "رزرو نوبت")]';
	if ( ! str_contains( $doc->textContent, $slug ) || ( $level >= 2 ) !== ( $xpath->query( $selector )->length > 0 ) ) {
		throw new RuntimeException( "$mode $level HTML" );
	}
	$user = wp_insert_user( [ 'role' => 'subscriber', 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
	wp_set_current_user( $user );
	$cookie = wp_generate_auth_cookie( $user, time() + 90, 'logged_in' );
	$_COOKIE[ LOGGED_IN_COOKIE ] = $cookie;
	$c = curl_init( $api . 'api/clinic/appointments' );
	curl_setopt_array( $c, [
		CURLOPT_HTTPHEADER => [ 'Content-Type: application/json', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $cookie,
		CURLOPT_POSTFIELDS => wp_json_encode( [ 'slotId' => $detail['slots'][0]['id'] ?? $t * 100000, 'notes' => 'synthetic' ] ),
		CURLOPT_TIMEOUT => 15, CURLOPT_RETURNTRANSFER => true,
	] );
	$result = json_decode( curl_exec( $c ), true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	if ( ( $level >= 2 ? 201 : 403 ) !== $status ) {
		throw new RuntimeException( "$mode $level POST $status" );
	}
	if ( $level >= 2 ) {
		$id = (int) ( $result['id'] ?? 0 );
		if ( ! $id || (int) get_post_meta( $id, 'cb_therapist_id', true ) !== $t
			|| ( $level >= 4 ) !== ( 'synthetic' === get_post_meta( $id, 'cb_notes', true ) )
			|| ( $level >= 4 ) !== ( 'synthetic' === ( $result['notes'] ?? null ) ) ) {
			throw new RuntimeException( "$mode $level appointment storage" );
		}
	}
	echo "$mode $level manifest, detail, HTML and POST OK\n";
} finally {
	wp_set_current_user( 1 );
	if ( ! empty( $id ) && (int) get_post_meta( $id, 'cb_therapist_id', true ) === $t ) {
		$wpdb->delete( $wpdb->prefix . 'cb_bookings', [ 'appointment_id' => $id, 'therapist_id' => $t ] );
		wp_delete_post( $id, true );
	}
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
	wp_delete_post( $page, true );
	wp_delete_post( $t, true );
}
