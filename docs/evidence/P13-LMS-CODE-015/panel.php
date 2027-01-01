<?php
if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$r = json_decode( stream_get_contents( STDIN ), true );
if ( 'init' === $r['op'] ) {
	$users = [];
	foreach ( [ 'carmilla_instructor', 'subscriber' ] as $role ) {
		$users[] = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => $role ] );
	}
	$course = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'Instructor demo', 'post_status' => 'draft', 'post_author' => $users[0] ] );
	echo wp_json_encode( [ $users[0], $users[1], $course ] );
	exit;
}
if ( 'state' === $r['op'] ) {
	echo wp_json_encode( [ get_post_status( $r['id'] ), get_the_title( $r['id'] ), (bool) get_post_meta( $r['id'], 'cb_quiz', true ),
		(bool) get_post_meta( $r['id'], 'cb_lessons', true ), get_user_meta( $r['student'], 'cb_course_policy_' . $r['id'], true )['action'] ?? '' ] );
	exit;
}
$uid = $r['uid'];
if ( 'login' === $r['op'] ) {
	$cookie = wp_generate_auth_cookie( $uid, time() + 300, 'logged_in' );
	$token = wp_parse_auth_cookie( $cookie, 'logged_in' )['token'];
	echo wp_json_encode( [ LOGGED_IN_COOKIE => $cookie, AUTH_COOKIE => wp_generate_auth_cookie( $uid, time() + 300, 'auth', $token ) ] );
	exit;
}
if ( ! preg_match( '~^/wp-admin/(admin|admin-post)\.php(\?|$)~', $r['path'] ) ) {
	exit( 2 );
}
$c = curl_init( 'http://127.0.0.1' . $r['path'] );
curl_setopt_array( $c, [ CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 10,
	CURLOPT_COOKIE => $r['cookie'], CURLOPT_HTTPHEADER => [ 'Host: localhost', 'Content-Type: application/x-www-form-urlencoded' ] ] );
if ( $r['body'] !== null ) {
	curl_setopt( $c, CURLOPT_POSTFIELDS, $r['body'] );
}
$raw = curl_exec( $c );
$info = curl_getinfo( $c );
preg_match( '/^Location: (.*)$/mi', substr( $raw, 0, $info['header_size'] ), $matches );
echo wp_json_encode( [ 'status' => $info['http_code'], 'location' => trim( $matches[1] ?? '' ), 'body' => substr( $raw, $info['header_size'] ) ] );
