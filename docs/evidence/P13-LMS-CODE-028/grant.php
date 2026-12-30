<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/tmp/local.php';
require '/var/www/html/wp-load.php';
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'Test playback', 'post_status' => 'publish' ] );
$source = 'https://example.invalid/private.webm';
update_post_meta( $id, 'cb_lessons', "Test|$source|paid" );
update_user_meta( $uid, "cb_course_prog_$id", [] );
$dir = "/tmp/qa-media/1/$id";
mkdir( $dir, 0700, true );
if ( ! copy( '/tmp/qa.webm', "$dir/" . hash( 'sha256', $source ) . '.webm' ) ) {
	exit( 2 );
}
wp_set_current_user( $uid );
$lesson = \Carmilla\Core\Academy\CourseCatalogService::detail_dto( get_post( $id ), $uid )['sections'][0]['lessons'][0];
if ( ! $lesson['videoUrl'] ) {
	exit( 3 );
}
// Pipe to browser.cjs only.
echo wp_json_encode( [
	'url' => $lesson['videoUrl'], 'name' => LOGGED_IN_COOKIE,
	'cookie' => wp_generate_auth_cookie( $uid, time() + 180, 'logged_in' ),
] );
