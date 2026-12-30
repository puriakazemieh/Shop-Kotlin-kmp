<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/tmp/test11.php';
$student = wp_insert_user( [ 'user_login' => wp_generate_uuid4(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ] );
update_user_meta( $student, "cb_course_prog_$other", [] );
wp_set_current_user( $student );
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $student, time() + 120, 'logged_in' );
$nonce = wp_create_nonce( 'wp_rest' );
foreach ( [ "courses/$other/quiz", 'lessons/' . Carmilla\Core\Academy\CourseCatalogService::lesson_id( $other, 0 ) . '/quiz' ] as $path ) {
	$ch = curl_init( 'http://127.0.0.1:8190/wp-json/carmilla/v1/api/academy/' . $path );
	curl_setopt_array( $ch, [
		CURLOPT_HTTPHEADER => [ 'Host: localhost', 'X-WP-Nonce: ' . $nonce ],
		CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
		CURLOPT_TIMEOUT => 8, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
	] );
	$raw = curl_exec( $ch );
	check11( curl_getinfo( $ch, CURLINFO_HTTP_CODE ) === 200 && preg_match( '/^Cache-Control:.*no-store/im', substr( $raw, 0, curl_getinfo( $ch, CURLINFO_HEADER_SIZE ) ) ), 'no-store' );
	$q = request11( $path, null, 200 );
	foreach ( $q['questions'] as $question ) {
		check11( [ 'index', 'text', 'options' ] === array_keys( $question ), 'question fields' );
		foreach ( $question['options'] as $option ) {
			check11( [ 'text' ] === array_keys( $option ) && ! preg_match( '/[*✓]/u', $option['text'] ), 'option fields' );
		}
	}
	request11( $path . '/submit', [ 'answers' => 0 ], 400 );
	$r = request11( $path . '/submit', [ 'answers' => [ 1, 0, 1 ], 'passed' => true, 'score' => 100, 'passScore' => 0 ], 200 );
	check11( 0 === $r['score'] && false === $r['passed'] && 67 === $r['passScore'] && empty( $r['certificateNumber'] ), 'server authority' );
}
check11( ! get_user_meta( $student, 'cb_certs', true ), 'no certificate' );
echo "student payload and grading OK\n";
