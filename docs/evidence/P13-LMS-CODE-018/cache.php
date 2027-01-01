<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
$slug = 'offline-' . wp_rand( 100000, 999999 );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => $slug, 'post_status' => 'publish', 'post_name' => $slug ] );
$dir = "/tmp/qa-media/1/$id";
mkdir( $dir, 0700, true );
if ( ! copy( '/tmp/qa.webm', $dir . '/' . hash( 'sha256', 'https://example.invalid/private.webm' ) . '.webm' ) ) {
	exit( 2 );
}
$page = wp_insert_post( [ 'post_type' => 'page', 'post_title' => 'Page ' . $slug, 'post_content' => '[carmilla_course id="' . $id . '"]', 'post_status' => 'publish' ] );
update_post_meta( $id, 'cb_lessons', 'Test|https://example.invalid/private.webm|paid' );
update_post_meta( $id, 'cb_price', 25 );
update_user_meta( $uid, "cb_course_policy_$id", [ 'action' => 'grant', 'until' => time() + 300 ] );
wp_set_current_user( $uid );
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $uid, time() + 180, 'logged_in' );
$nonce = wp_create_nonce( 'wp_rest' );
$paths = [
	'/wp-json/carmilla/v1/api/courses/' . $slug,
	'/wp-json/carmilla/v1/api/courses',
	wp_parse_url( get_permalink( $id ), PHP_URL_PATH ),
	wp_parse_url( get_permalink( $page ), PHP_URL_PATH ),
];
foreach ( [ 'guest', 'student', 'revoked' ] as $role ) {
	if ( 'revoked' === $role ) {
		update_user_meta( $uid, "cb_course_policy_$id", [ 'action' => 'revoke', 'until' => 0 ] );
	}
	foreach ( $paths as $i => $path ) {
		$c = curl_init( 'http://127.0.0.1:8190' . $path );
		$headers = [ 'Host: localhost' ];
		if ( 'guest' !== $role ) {
			$headers[] = 'X-WP-Nonce: ' . $nonce;
			curl_setopt( $c, CURLOPT_COOKIE, LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ] );
		}
		curl_setopt_array( $c, [ CURLOPT_HTTPHEADER => $headers, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 12, CURLOPT_RETURNTRANSFER => true ] );
		$r = curl_exec( $c );
		$size = curl_getinfo( $c, CURLINFO_HEADER_SIZE );
		$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
		if ( 200 !== $status || ! preg_match( '/^Cache-Control:.*no-store/im', substr( $r, 0, $size ) )
			|| ( 0 === $i && ( 'student' === $role ) !== str_contains( substr( $r, $size ), 'carmilla_lesson' ) ) ) {
			preg_match( '/^Cache-Control:.*$/mi', substr( $r, 0, $size ), $m );
			echo "has title ", (int) str_contains( $r, $slug ), " ", $m[0] ?? 'none', " ", $path, " ";
			echo "failed $role $i $status\n";
			exit( 1 );
		}
	}
}
echo "12 no-store responses and authorization OK\n";
