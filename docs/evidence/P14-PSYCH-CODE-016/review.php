<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function check_role148( $pass, $label ) {
	if ( ! $pass ) {
		throw new RuntimeException( $label );
	}
}
function user148( $role ) {
	$id = wp_insert_user( [ 'role' => $role, 'user_email' => wp_generate_uuid4() . '@example.invalid', 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
	check_role148( is_int( $id ), 'user' );
	return $id;
}
function post148( $type ) {
	$id = wp_insert_post( [ 'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Synthetic ' . wp_rand() ] );
	check_role148( $id > 0, 'post' );
	return $id;
}
function http148( $uid, $suffix, $expected, $body = null ) {
	global $count;
	wp_set_current_user( $uid );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $uid, time() + 120, 'logged_in' );
	$c = curl_init( 'http://127.0.0.1:8190/wp-json/carmilla/v1/api/' . $suffix );
	curl_setopt_array( $c, [
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'Content-Type: application/json', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 12, CURLOPT_RETURNTRANSFER => true,
	] );
	if ( null !== $body ) {
		curl_setopt( $c, CURLOPT_POSTFIELDS, wp_json_encode( $body ) );
	}
	$raw = curl_exec( $c );
	$r = json_decode( $raw, true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check_role148( $expected === $status, "HTTP $status expected $expected at step $count" );
	++$count;
	return $r;
}
$count = 0;
$a = user148( 'subscriber' );
$reviewer = user148( 'carmilla_therapist' );
$b = user148( 'subscriber' );
$id = post148( 'cb_psychtest' );
try {
	$registry = [ 'owner' => 'synthetic', 'license' => 'example-only', 'version' => '1', 'norm' => 'demo', 'locale' => 'fa-IR' ];
	update_post_meta( $id, 'cb_questions', "A | x=0,y=4\nB | x=-3,y=-1" );
	update_post_meta( $id, 'cb_result_mode', 'COUNSELOR' );
	\Carmilla\Core\Psych\QuestionnaireRegistry::configure( $id, $registry );
	$r = http148( $a, "psych-tests/$id/submit", 200, [ 'answers' => [ 1, 1 ] ] );
	$attempt = $r['id'];
	$path = "my-psych-tests/$attempt/result";
	$admin = 'admin/psych-tests';
	$submit = "$admin/user-tests/$attempt/interpret";
	$text = [ 'interpretation' => 'Synthetic review' ];
	check_role148( ! isset( $r['score'] ) && ! isset( $r['maxScore'] ) && ! isset( $r['totalScore'] ), 'early score' );
	check_role148( ! isset( http148( $a, $path, 200 )['totalScore'] ), 'early detail' );
	http148( $b, $path, 404 );
	$list = array_column( http148( $a, 'my-psych-tests', 200 ), null, 'id' );
	check_role148( ! isset( $list[ $attempt ]['totalScore'] ), 'early list' );
	http148( 1, $submit, 404, $text );
	$key = '_carmilla_psych_reviewer_' . get_current_blog_id() . '_' . $attempt;
	update_user_meta( $a, 'cb_psychtest_history', [ [ 'title' => 'Synthetic', 'score' => 99112233, 'interpretation' => 'sentinel-old' ] ] );
	$export = wp_json_encode( \Carmilla\Core\Privacy\PrivacyManager::export_user_data( get_userdata( $a )->user_email ) );
	check_role148( str_contains( $export, 'carmilla-test-0' ) && ! str_contains( $export, '99112233' ) && ! str_contains( $export, 'sentinel-old' ), 'export' );
	http148( $b, $submit, 403, $text );
	update_user_meta( $a, $key, $reviewer );
	update_user_meta( $b, $key, $reviewer );
	http148( $reviewer, $submit, 404, $text );
	delete_user_meta( $b, $key );
	http148( 1, $submit, 404, $text );
	$pending = http148( $reviewer, "$admin/pending-interpretations", 200 );
	check_role148( in_array( $id, array_column( $pending, 'testId' ), true ), 'assignment' );
	delete_user_meta( $a, $key );
	http148( $reviewer, $submit, 404, $text );
	update_user_meta( $a, $key, $reviewer );
	http148( $reviewer, $submit, 200, $text );
	http148( $reviewer, $submit, 404, $text );
	$final = http148( $a, $path, 200 );
	check_role148( 3 === $final['totalScore'] && $text['interpretation'] === $final['interpretation'], 'approved' );
	echo "$count review checks OK\n";
} finally {
	if ( isset( $key ) ) {
		delete_user_meta( $a, $key );
	}
	wp_delete_post( $id, true );
}
