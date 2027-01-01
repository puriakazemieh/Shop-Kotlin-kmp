<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
if ( 'theme' === $argv[1] ) {
	$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'Shared test fixture', 'post_status' => 'draft' ] );
	update_post_meta( $id, 'cb_lessons', 'A||paid' );
	update_post_meta( $id, 'cb_quiz', 'Q|Yes*|No' );
	update_option( 'qa15_course', $id );
}
$id = get_option( 'qa15_course' );
$claims = get_option( 'carmilla_license_claims' );
$settings = get_option( 'cb_manifest_features' );
$cookie = wp_generate_auth_cookie( 1, time() + 240, 'logged_in' );
$token = wp_parse_auth_cookie( $cookie, 'logged_in' )['token'];
$auth = wp_generate_auth_cookie( 1, time() + 240, 'auth', $token );
try {
	foreach ( [ 'on', 'off', 'unlicensed', 'on' ] as $case ) {
		$local = $claims;
		if ( 'unlicensed' === $case ) {
			$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base' ];
		}
		update_option( 'carmilla_license_claims', $local );
		update_option( 'cb_manifest_features', [ 'academy.core' => true, 'academy.courses' => 'off' !== $case ] + $settings );
		$c = curl_init( 'http://127.0.0.1/wp-admin/admin.php?page=carmilla-academy&course=' . (int) $id );
		curl_setopt_array( $c, [
			CURLOPT_HTTPHEADER => [ 'Host: localhost' ], CURLOPT_TIMEOUT => 15,
			CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $cookie . '; ' . AUTH_COOKIE . '=' . $auth,
			CURLOPT_RETURNTRANSFER => true,
		] );
		$html = curl_exec( $c );
		$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
		echo "$case $status ";
		if ( ! in_array( $status, 'on' === $case ? [ 200 ] : [ 403, 404 ], true )
			|| ( 'on' === $case ) !== str_contains( $html, 'Q|Yes*|No' )
			|| ( 'on' === $case ) !== str_contains( $html, 'Shared test fixture' )
			|| 'draft' !== get_post_status( $id ) || 'A||paid' !== get_post_meta( $id, 'cb_lessons', true ) ) {
			throw new RuntimeException( 'Host state mismatch' );
		}
	}
	echo "OK\n";
} finally {
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
}
