<?php
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) || 'cli' !== PHP_SAPI ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'Playback' . wp_rand(), 'post_status' => 'publish' ] );
$source = 'https://example.invalid/test.webm';
update_post_meta( $id, 'cb_lessons', "Test|$source|paid" );
$page = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Academy' . wp_rand(), 'post_content' => '[carmilla_courses]' ] );
$dir = "/tmp/qa-media/1/$id";
mkdir( $dir, 0700, true );
if ( ! copy( '/tmp/qa.webm', "$dir/" . hash( 'sha256', $source ) . '.webm' ) ) {
	exit( 2 );
}
// Pipe directly to the test process. Never print or archive session data.
echo wp_json_encode( [
	'url' => get_permalink( $page ), 'course' => $id, 'name' => LOGGED_IN_COOKIE,
	'cookies' => [ wp_generate_auth_cookie( $uid, time() + 180, 'logged_in' ), wp_generate_auth_cookie( $uid, time() + 180, 'logged_in' ) ],
] );
