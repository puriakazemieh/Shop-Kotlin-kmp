<?php
use Carmilla\Core\Academy\CourseQuizService as Quiz;
use Carmilla\Core\Academy\CourseCatalogService as Catalog;
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function check11( $ok, $label ) {
	if ( ! $ok ) {
		echo "failed $label\n";
		exit( 1 );
	}
}
function err11( $r, $code ) {
	check11( is_wp_error( $r ) && $r->get_error_code() === $code, $code );
}
$uid = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'Quiz test', 'post_status' => 'publish' ] );
update_user_meta( $uid, "cb_course_prog_$id", [] );
update_post_meta( $id, 'cb_lessons', 'lesson||paid' );
$lid = Catalog::lesson_id( $id, 0 );
$raw = "A|a*|b\nB|b|a*\nC|c*|d";
Quiz::upsert_course_quiz( $id, [ 'questions' => $raw, 'passScore' => 67, 'attemptLimit' => 2, 'timeLimitSeconds' => 60, 'shuffle' => true ] );
err11( Quiz::submit_course_quiz( $id, $uid, [ 0, 1, 0 ] ), 'QUIZ_NOT_STARTED' );
$a = Quiz::get_course_quiz( $id, $uid );
$b = Quiz::get_course_quiz( $id, $uid );
check11( $a === $b && 1 === $a['attempt'] && $a['expiresAt'] > time(), 'stable' );
$indexes = array_column( $a['questions'], 'index' );
sort( $indexes );
check11( [ 0, 1, 2 ] === $indexes, 'identity' );
err11( Quiz::submit_course_quiz( $id, $uid, [ false ] ), 'INVALID_ANSWERS' );
$r = Quiz::submit_course_quiz( $id, $uid, [ 0, 0, 1 ] );
check11( 33 === $r['score'] && ! $r['passed'], 'fail' );
$b = Quiz::get_course_quiz( $id, $uid );
check11( 2 === $b['attempt'], 'last' );
$r = Quiz::submit_course_quiz( $id, $uid, [ 0, 1, 1 ] );
check11( 67 === $r['score'] && $r['passed'], 'boundary' );
$r = Quiz::submit_course_quiz( $id, $uid, [] );
check11( 67 === $r['score'] && $r['duplicateAttempt'], 'replay' );
update_post_meta( $id, 'cb_lesson_quiz_0', [ 'questions' => $raw, 'passScore' => 68 ] );
$l = Quiz::get_lesson_quiz( $lid, $uid );
check11( 1 === $l['attempt'], 'independent' );
$r = Quiz::submit_lesson_quiz( $lid, $uid, [ 0, 1, 1 ] );
check11( 67 === $r['score'] && ! $r['passed'], 'below' );
Quiz::get_lesson_quiz( $lid, $uid );
$key = 'cb_quiz_state_l_' . $lid;
$state = get_user_meta( $uid, $key, true );
$state['expiresAt'] = time();
update_user_meta( $uid, $key, $state );
err11( Quiz::submit_lesson_quiz( $lid, $uid, [ 0, 1, 0 ] ), 'QUIZ_EXPIRED' );
err11( Quiz::get_lesson_quiz( $lid, $uid ), 'ATTEMPT_LIMIT' );
echo "quiz timing, thresholds, replay, limits OK\n";

wp_set_current_user( $uid );
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $uid, time() + 120, 'logged_in' );
$nonce = wp_create_nonce( 'wp_rest' );
function request11( $path, $body, $expected ) {
	global $nonce;
	$c = curl_init( 'http://127.0.0.1:8190/wp-json/carmilla/v1/api/academy/' . $path );
	curl_setopt_array( $c, [
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'Content-Type: application/json', 'X-WP-Nonce: ' . $nonce ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 8,
		CURLOPT_RETURNTRANSFER => true,
	] );
	if ( null !== $body ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, wp_json_encode( $body ) );
	}
	$r = json_decode( curl_exec( $c ), true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check11( $expected === $status && is_array( $r ), 'HTTP ' . $status . ' expected ' . $expected );
	return $r;
}
$other = wp_insert_post( [ 'post_type' => 'cb_course', 'post_title' => 'HTTP quiz', 'post_status' => 'publish' ] );
update_user_meta( $uid, "cb_course_prog_$other", [] );
update_post_meta( $other, 'cb_lessons', 'lesson||paid' );
update_post_meta( $other, 'cb_lesson_quiz_0', [ 'questions' => $raw, 'passScore' => 67 ] );
Quiz::upsert_course_quiz( $other, [ 'questions' => $raw, 'passScore' => 67, 'attemptLimit' => 1, 'timeLimitSeconds' => 60, 'shuffle' => true ] );
foreach ( [ "courses/$other/quiz", 'lessons/' . Catalog::lesson_id( $other, 0 ) . '/quiz' ] as $path ) {
	$post = [ 'answers' => [ 0, 1, 1 ] ];
	request11( $path . '/submit', $post, 409 );
	$q = request11( $path, null, 200 );
	check11( 1 === $q['attempt'] && 3 === count( $q['questions'] ), 'open' );
	$r = request11( $path . '/submit', $post, 200 );
	check11( 67 === $r['score'] && true === $r['passed'], 'HTTP score' );
	$r = request11( $path . '/submit', [ 'answers' => [] ], 200 );
	check11( 67 === $r['score'] && true === $r['duplicateAttempt'], 'HTTP replay' );
}
echo "8 HTTP checks OK\n";
