<?php
// Disposable local WordPress only. Requires the test mail interceptor.
if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
function verify_011a( $condition, $label ) {
	if ( ! $condition ) {
		fwrite( STDERR, "Failed $label\n" );
		exit( 1 );
	}
	echo "Passed $label\n";
}
$url = 'http://127.0.0.1/?carmilla_account=privacy';
verify_011a( 'http://127.0.0.1' === home_url() && file_exists( WPMU_PLUGIN_DIR . '/fixture.php' ), 'local isolation' );
$page = wp_remote_get( $url );
verify_011a( false !== strpos( wp_remote_retrieve_body( $page ), 'wp-login.php' ) && false === strpos( wp_remote_retrieve_body( $page ), 'name="rights_nonce"' ), 'public instructions' );
verify_011a( 401 === wp_remote_retrieve_response_code( wp_remote_post( $url ) ), 'anonymous rejected' );
$name = 'fixture_' . wp_generate_password( 10, false );
$id = wp_create_user( $name, wp_generate_password(), $name . '@example.invalid' );
$headers = [ 'Cookie' => LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $id, time() + 300, 'logged_in' ) ];
$html = wp_remote_retrieve_body( wp_remote_get( $url, [ 'headers' => $headers ] ) );
verify_011a( preg_match( '/name="rights_nonce" value="([^"]+)"/', $html, $m ), 'authenticated form' );
$post = static function ( $action, $nonce ) use ( $url, $headers ) {
	return wp_remote_retrieve_response_code( wp_remote_post( $url, [
		'headers' => $headers,
		'body' => [ 'rights_nonce' => $nonce, 'rights_action' => $action, 'user_id' => 1, 'email' => 'other@example.invalid' ],
	] ) );
};
verify_011a( 403 === $post( 'remove_personal_data', 'invalid' ), 'nonce required' );
verify_011a( 400 === $post( 'other', $m[1] ), 'allowlist' );
foreach ( [ 'remove_personal_data', 'export_personal_data' ] as $action ) {
	verify_011a( 200 === $post( $action, $m[1] ), 'accepted ' . $action );
	verify_011a( 409 === $post( $action, $m[1] ), 'duplicate rejected' );
	wp_cache_delete( 'fixture_confirmation', 'options' );
	$link = get_option( 'fixture_confirmation' );
	verify_011a( 0 === strpos( $link, 'http://127.0.0.1/wp-login.php?' ), 'local confirmation' );
	wp_remote_get( $link );
	parse_str( wp_parse_url( $link, PHP_URL_QUERY ), $params );
	$request = wp_get_user_request( (int) $params['request_id'] );
	verify_011a( $request && (int) $request->user_id === $id && $request->action_name === $action && 'request-confirmed' === $request->status, 'confirmed own request for admin' );
}
verify_011a( (bool) get_userdata( $id ), 'no automatic deletion' );
$admin_id = 1;
$admin_cookie = wp_generate_auth_cookie( $admin_id, time() + 300, 'auth' );
$admin_page = wp_remote_get( 'http://127.0.0.1/wp-admin/erase-personal-data.php', [
	'headers' => [ 'Cookie' => AUTH_COOKIE . '=' . $admin_cookie . '; ' . LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $admin_id, time() + 300, 'logged_in' ) ],
] );
verify_011a( false !== strpos( wp_remote_retrieve_body( $admin_page ), 'درخواست حذف حساب و داده‌ها.' ), 'account marker visible in admin' );
$name = 'mail_' . wp_generate_password( 10, false );
$id = wp_create_user( $name, wp_generate_password(), $name . '@example.invalid' );
$headers['Cookie'] = LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $id, time() + 300, 'logged_in' );
$html = wp_remote_retrieve_body( wp_remote_get( $url, [ 'headers' => $headers ] ) );
preg_match( '/name="rights_nonce" value="([^"]+)"/', $html, $m );
update_option( 'fixture_mail_failure', true );
$response = wp_remote_post( $url, [
	'headers' => $headers,
	'body' => [ 'rights_nonce' => $m[1], 'rights_action' => 'remove_personal_data' ],
] );
delete_option( 'fixture_mail_failure' );
verify_011a( 503 === wp_remote_retrieve_response_code( $response ), 'mail failure is explicit' );
