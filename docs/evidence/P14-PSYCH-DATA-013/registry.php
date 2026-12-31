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
	$id = wp_insert_user( [ 'role' => $role, 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password() ] );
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
	$r = json_decode( curl_exec( $c ), true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check_role148( $expected === $status, "HTTP $status expected $expected at step $count" );
	++$count;
	return $r;
}
$count = 0;
$a = user148( 'subscriber' );
$b = user148( 'subscriber' );
$id = post148( 'cb_psychtest' );
try {
	$registry = [ 'owner' => 'synthetic', 'license' => 'example-only', 'version' => '1', 'norm' => 'demo', 'locale' => 'fa-IR' ];
	update_post_meta( $id, 'cb_questions', 'First | left=1,right=7' );
	update_post_meta( $id, 'cb_ranges', '1|7|v1' );
	$direct = "psych-tests/$id/submit";
	$answers = [ 'answers' => [ 1 ] ];
	http148( $a, $direct, 409, $answers );
	\Carmilla\Core\Psych\QuestionnaireRegistry::configure( $id, $registry );
	$mine = 'my-psych-tests';
	$item = array_column( http148( $a, $mine, 200 ), null, 'testId' )[ $id ];
	check_role148( '1' === $item['questionnaireVersion'], 'version' );
	$path = $mine . '/' . $item['id'];
	update_post_meta( $id, 'cb_questions', 'Second | left=1,right=9' );
	update_post_meta( $id, 'cb_ranges', '1|9|v2' );
	http148( $b, $direct, 409, $answers );
	$registry['version'] = '2';
	\Carmilla\Core\Psych\QuestionnaireRegistry::configure( $id, $registry );
	$questions = http148( $a, $path . '/questions', 200 );
	check_role148( 'First' === $questions['questions'][0]['text'] && ! isset( $questions['questions'][0]['options'][1]['score'] )
		&& ! str_contains( wp_json_encode( $questions ), 'example-only' ), 'old question, no scoring' );
	$v1 = http148( $a, $path . '/submit', 200, $answers );
	check_role148( 7 === $v1['totalScore'] && 'v1' === $v1['interpretation'], 'old score' );
	$v2 = http148( $b, $direct, 200, $answers );
	check_role148( 9 === $v2['totalScore'] && 'v2' === $v2['interpretation'] && 9 === $v2['maxScore'], 'new score' );
	$rows = get_user_meta( $a, 'cb_psych_attempts', true );
	foreach ( $rows as &$row ) {
		unset( $row['questionnaireVersion'] );
	}
	unset( $row );
	update_user_meta( $a, 'cb_psych_attempts', $rows );
	http148( $a, $path . '/questions', 409 );
	http148( $a, $path . '/submit', 409, $answers );
	echo "$count HTTP registry checks OK\n";
} finally {
	wp_set_current_user( 1 );
	wp_delete_post( $id, true );
}
