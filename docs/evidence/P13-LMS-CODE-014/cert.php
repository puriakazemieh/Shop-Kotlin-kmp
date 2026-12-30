<?php
use Carmilla\Core\Academy\CourseQuizService as Quiz;
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function check14( $test, $name ) {
	if ( ! $test ) {
		echo "failed $name\n";
		exit( 1 );
	}
}
function http14( $path, $status, $user = 0, $post = null ) {
	$c = curl_init( 'http://127.0.0.1:8190' . $path );
	$headers = [ 'Host: localhost' ];
	if ( $user ) {
		wp_set_current_user( $user );
		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $user, time() + 180, 'logged_in' );
		curl_setopt( $c, CURLOPT_COOKIE, LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ] );
		$headers[] = 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' );
	}
	curl_setopt_array( $c, [ CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_HEADER => true ] );
	if ( null !== $post ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, http_build_query( $post ) );
	}
	$r = curl_exec( $c );
	$actual = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check14( $actual === $status, "HTTP $actual expected $status" );
	$size = curl_getinfo( $c, CURLINFO_HEADER_SIZE );
	if ( ! $user ) {
		check14( preg_match( '/^Cache-Control:.*no-store/im', substr( $r, 0, $size ) ), 'no-store' );
	}
	$body = substr( $r, $size );
	check14( false === strpos( $body, 'FixturePrivate' ), 'privacy' );
	return $body;
}
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'QA Verify', 'post_status' => 'publish' ] );
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'display_name' => 'FixturePrivate', 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
update_post_meta( $id, 'cb_quiz', 'Q|Yes*|No' );
update_user_meta( $uid, "cb_course_prog_$id", [] );
check14( '' === Quiz::issue_certificate( $id, $uid ), 'premature issuance' );
$result = Quiz::submit_course_quiz( $id, $uid, [ 0 ] );
$num = $result['certificateNumber'];
check14( preg_match( '/^CB-[0-9A-F]{32}$/D', $num ), 'format' );
if ( 'browser' === ( $argv[1] ?? '' ) ) {
	echo wp_json_encode( [ 'number' => $num ] );
	exit;
}
$page = '/wp-admin/admin-post.php?action=carmilla_verify';
$api = '/wp-json/carmilla/v1/api/courses/certificates/verify/' . $num;
$revoke = '/wp-json/carmilla/v1/api/admin/courses/certificates/' . $num . '/revoke';
check14( str_contains( http14( $page, 200 ), '<form' ), 'form' );
check14( str_contains( http14( $page, 200, 0, [ 'number' => $num ] ), 'QA Verify' ), 'valid page' );
$valid = json_decode( http14( $api, 200 ), true );
check14( $valid['valid'] && 4 === count( $valid ), 'verified' );
http14( $revoke, 403, $uid, [] );
http14( $revoke, 200, 1, [] );
http14( $revoke, 200, 1, [] );
check14( ! json_decode( http14( $api, 200 ), true )['valid'], 'revoked' );
check14( ! str_contains( http14( $page, 200, 0, [ 'number' => $num ] ), 'QA Verify' ), 'invalid page' );
wp_cache_delete( $uid, 'user_meta' );
$result = Quiz::submit_course_quiz( $id, $uid, [ 0 ] );
check14( ! $result['certificateNumber'] && ! Quiz::list_certificates( $uid ), 'reissue' );
echo "certificate and 8 HTTP checks OK\n";
$legacy = 'CB-' . strtoupper( bin2hex( random_bytes( 5 ) ) );
$rows = get_option( 'cb_cert_index', [] );
$rows[ $legacy ] = [ 'courseTitle' => 'Legacy', 'userName' => 'FixturePrivate', 'issuedAt' => '2025-02-01' ];
update_option( 'cb_cert_index', $rows, false );
$entry = Quiz::verify_certificate( $legacy );
check14( $entry['valid'] && ! isset( $entry['userName'] ), 'legacy' );
$project = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'QA Project pass', 'post_status' => 'publish' ] );
update_post_meta( $project, 'cb_requires_project', '1' );
update_post_meta( $project, 'cb_quiz', 'Q|Yes*|No' );
update_user_meta( $uid, "cb_course_prog_$project", [] );
$r = Quiz::submit_course_quiz( $project, $uid, [ 0 ] );
check14( $r['passed'] && ! $r['certificateNumber'], 'project required' );
$work = get_option( 'cb_submissions', [] );
$work[] = [ 'id' => 999999 + $project, 'courseId' => $project, 'userId' => $uid, 'status' => 'APPROVED', 'fileUrl' => 'https://example.invalid/test' ];
update_option( 'cb_submissions', $work, false );
$r = Quiz::submit_course_quiz( $project, $uid, [ 0 ] );
check14( ! empty( $r['certificateNumber'] ), 'approved' );
echo "legacy and project OK\n";
