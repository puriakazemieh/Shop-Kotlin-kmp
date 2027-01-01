<?php
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) || 'cli' !== PHP_SAPI ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'Playback' . wp_rand(), 'post_status' => 'publish' ] );
$source = 'https://example.invalid/test.webm';
update_post_meta( $id, 'cb_lessons', "Test|$source|paid" );
update_user_meta( $uid, "cb_course_prog_$id", [] );
$dir = "/tmp/qa-media/1/$id";
mkdir( $dir, 0755, true );
if ( ! copy( '/tmp/qa.webm', "$dir/" . hash( 'sha256', $source ) . '.webm' ) ) {
	exit( 2 );
}
foreach ( [ '/tmp/qa-media', '/tmp/qa-media/1', $dir, "$dir/" . hash( 'sha256', $source ) . '.webm' ] as $path ) {
	chmod( $path, is_dir( $path ) ? 0755 : 0644 );
}
// Pipe directly to the test process. Never print or archive session data.
echo wp_json_encode( [
	'url' => get_permalink( $id ), 'name' => LOGGED_IN_COOKIE,
	'cookies' => [ wp_generate_auth_cookie( $uid, time() + 600, 'logged_in' ), wp_generate_auth_cookie( $uid, time() + 600, 'logged_in' ) ],
] );
