<?php
use Carmilla\Core\Academy\CourseCatalogService as Catalog;

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}
require '/tmp/local.php';
require '/var/www/html/wp-load.php';
wp_set_current_user( 1 );
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_status' => 'publish', 'post_title' => 'Media' ] );
$source = 'https://example.invalid/protected.mp4';
$file = 'https://example.invalid/extra.pdf';
update_post_meta( $id, 'cb_lessons', "L|$source|paid" );
update_post_meta( $id, 'cb_lesson_files_0', [ [ 'url' => $file, 'name' => 'PDF' ] ] );
update_user_meta( $uid, "cb_course_prog_$id", [] );
wp_set_current_user( $uid );
$dir = CARMILLA_LESSON_ROOT . "/1/$id";
mkdir( $dir, 0700, true );
file_put_contents( "$dir/" . hash( 'sha256', $source ) . '.mp4', '0123456789' );
file_put_contents( "$dir/" . hash( 'sha256', $file ) . '.pdf', 'attachment' );
$lesson = static function () use ( $uid, $id ) {
	return Catalog::detail_dto( get_post( $id ), $uid )['sections'][0]['lessons'][0];
};
$data = $lesson();
$url = $data['videoUrl'];
if ( ! $url || false !== strpos( wp_json_encode( $data ), 'example.invalid' ) ) {
	exit( 2 );
}
$check = static function ( $url, $actor, $status, $range = '', $body = null ) {
	$headers = [ 'Host' => 'localhost' ];
	if ( $range ) {
		$headers['Range'] = 'bytes=' . $range;
	}
	if ( $actor ) {
		$headers['Cookie'] = LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $actor, time() + 90, 'logged_in' );
	}
	$r = wp_remote_get( str_replace( 'http://localhost/', 'http://127.0.0.1:8187/', $url ), [
		'headers' => $headers, 'redirection' => 0, 'timeout' => 10,
	] );
	if ( $status !== wp_remote_retrieve_response_code( $r ) ||
		( null !== $body && $body !== wp_remote_retrieve_body( $r ) ) ||
		false === strpos( wp_remote_retrieve_header( $r, 'cache-control' ), 'no-store' ) ) {
		echo 'expected ', $status, ' got ', (int) wp_remote_retrieve_response_code( $r ), PHP_EOL;
		exit( 3 );
	}
};
$check( $url, $uid, 200, '', '0123456789' );
$check( $url, $uid, 206, '2-5', '2345' );
$check( $url, $uid, 206, '-3', '789' );
$check( $url, $uid, 416, '12-' );
$check( $data['resourceFiles'][0]['url'], $uid, 200, '', 'attachment' );
$check( $url, 0, 403 );
$check( $url, 1, 403 );
$check( add_query_arg( 'lesson', Catalog::lesson_id( $id + 1, 0 ), $url ), $uid, 403 );
$check( add_query_arg( 'slot', 1, $url ), $uid, 403 );
add_filter( 'carmilla_media_ttl', static function () { return 1; } );
$short = $lesson()['videoUrl'];
sleep( 2 );
$check( $short, $uid, 403 );
update_user_meta( $uid, "cb_course_policy_$id", [ 'action' => 'revoke' ] );
$check( $url, $uid, 403 );
echo "11 HTTP media checks OK\n";
