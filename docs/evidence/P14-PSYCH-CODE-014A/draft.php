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
	$raw = curl_exec( $c );
	$r = json_decode( $raw, true );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	check_role148( $expected === $status, "HTTP $status expected $expected at step $count" );
	if ( 'yes' === getenv( 'CAPTURE_SYNTHETIC_DTO' ) && in_array( $count, [ 4, 5, 13 ], true ) ) {
		check_role148( is_array( $r ), 'JSON' );
		echo $raw, "\n";
	}
	++$count;
	return $r;
}
$count = 0;
$a = user148( 'subscriber' );
$b = user148( 'subscriber' );
$id = post148( 'cb_psychtest' );
try {
	$registry = [ 'owner' => 'synthetic', 'license' => 'example-only', 'version' => '1', 'norm' => 'demo', 'locale' => 'fa-IR' ];
	update_post_meta( $id, 'cb_questions', "A | x=0,y=4\nB | x=-3,y=-1" );
	update_post_meta( $id, 'cb_ranges', "-3|-1|first\n0|3|second" );
	\Carmilla\Core\Psych\QuestionnaireRegistry::configure( $id, $registry );
	$mine = 'my-psych-tests';
	$item = array_column( http148( $a, $mine, 200 ), null, 'testId' )[ $id ];
	$path = $mine . '/' . $item['id'];
	$save = [ 'answers' => [ 0 ] ];
	http148( $b, "$path/draft", 404, $save );
	http148( $a, "$path/draft", 422, [ 'answers' => [ 5 ] ] );
	http148( $a, "$path/draft", 400, [] );
	http148( $a, "$path/draft", 200, $save );
	$q = http148( $a, "$path/questions", 200 );
	check_role148( [ 0 ] === $q['draftAnswers'] && ! isset( $q['ranges'] ) && ! isset( $q['questions'][0]['options'][1]['score'] ), 'resume and redact' );
	foreach ( [ [], [ 1 ], [ 1, 1, 1 ], [ 0, -1 ], [ true, 0 ], [ 0, '0' ], [ 1, 2 ] ] as $wrong ) {
		http148( $a, "$path/submit", 422, [ 'answers' => $wrong ] );
	}
	$body = [ 'answers' => [ 0, 0 ], 'score' => 500 ];
	$first = http148( $a, "$path/submit", 200, $body );
	check_role148( -3 === $first['totalScore'] && 'first' === $first['interpretation'], 'minimum' );
	http148( $a, "$path/draft", 409, $save );
	http148( $a, "$path/submit", 409, $body );
	check_role148( [] === http148( $a, "$path/questions", 200 )['draftAnswers'], 'draft erased' );
	$second = http148( $a, "psych-tests/$id/submit", 200, [ 'answers' => [ 1, 1 ] ] );
	check_role148( 3 === $second['totalScore'] && 3 === $second['maxScore'] && $first['id'] !== $second['id'], 'maximum and distinct' );
	check_role148( -3 === http148( $a, "$path/result", 200 )['totalScore'], 'preserved' );
	echo "$count draft, validation and scoring HTTP checks OK\n";
} finally {
	wp_set_current_user( 1 );
	wp_delete_post( $id, true );
}
