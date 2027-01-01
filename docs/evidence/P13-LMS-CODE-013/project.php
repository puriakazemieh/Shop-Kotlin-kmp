<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'QA project', 'post_status' => 'publish' ] );
update_post_meta( $id, 'cb_requires_project', '1' );
$path = "/wp-json/carmilla/v1/api/academy/courses/$id/project";
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
wp_set_current_user( $uid );
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $uid, time() + 180, 'logged_in' );
$nonce = wp_create_nonce( 'wp_rest' );
function request13( $status, $data = null, $target = null ) {
	global $nonce, $path;
	$c = curl_init( 'http://127.0.0.1:8191' . ( $target ?? $path ) );
	curl_setopt_array( $c, [
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'X-WP-Nonce: ' . $nonce ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 8,
		CURLOPT_RETURNTRANSFER => true,
	] );
	if ( is_string( $data ) ) {
		curl_setopt( $c, CURLOPT_HTTPHEADER, [ 'Host: localhost', 'X-WP-Nonce: ' . $nonce, 'Content-Type: application/json' ] );
	}
	if ( null !== $data ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, $data );
	}
	$r = curl_exec( $c );
	$actual = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	echo $actual, ' ';
	if ( $actual !== $status ) {
		echo "expected $status\n";
		exit( 3 );
	}
	return $r;
}
function file13( $body, $name = 'task.txt' ) {
	return [ 'file' => new CURLStringFile( $body, $name, 'application/octet-stream' ) ];
}
request13( 403 );
update_user_meta( $uid, "cb_course_prog_$id", [] );
request13( 400, [ 'note' => 'missing' ] );
request13( 415, file13( "clean\n", 'wrong.png' ) );
request13( 413, file13( str_repeat( 'a', 1048577 ) ) );
request13( 503, file13( "unknown\n" ) );
request13( 422, file13( "reject\n" ) );
$upload = json_decode( request13( 201, file13( "clean\n" ) ), true );
$mine = json_decode( request13( 200 ), true );
if ( empty( $mine['found'] ) || $upload !== $mine['submission'] || false === strpos( $upload['fileUrl'], 'admin-post.php?' ) ) {
	exit( 4 );
}
$file = '/wp-admin/admin-post.php?' . parse_url( $upload['fileUrl'], PHP_URL_QUERY );
if ( "clean\n" !== request13( 200, null, $file ) ) {
	exit( 5 );
}
request13( 400, wp_json_encode( [ 'fileUrl' => 'http://example.invalid/work' ] ), $path . '/link' );
$linked = json_decode( request13( 201, wp_json_encode( [ 'fileUrl' => 'https://example.invalid/work' ] ), $path . '/link' ), true );
if ( $linked['id'] !== $upload['id'] || 'https://example.invalid/work' !== $linked['fileUrl'] ) {
	exit( 6 );
}
request13( 403, null, $file );
$second = json_decode( request13( 201, file13( "clean\n" ) ), true );
$file = '/wp-admin/admin-post.php?' . parse_url( $second['fileUrl'], PHP_URL_QUERY );
request13( 200, null, $file );
delete_user_meta( $uid, "cb_course_prog_$id" );
request13( 403, null, $file );
request13( 403 );
echo "OK\n";
