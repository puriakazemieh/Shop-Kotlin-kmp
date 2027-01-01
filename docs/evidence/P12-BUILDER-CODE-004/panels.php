<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
$_SERVER['HTTPS'] = 'on';
define( "WP_ADMIN", true );
require '/var/www/html/wp-load.php';
wp_set_current_user( 1 );
update_option( 'carmilla_license_claims', [
	'status' => 'active', 'site_url' => get_site_url(), 'builders' => [ 'android' => true, 'pwa' => true ],
] );
$theme = 'theme' === $argv[1];
$handle = $theme ? 'carmilla_theme_builder_handle_action' : [ 'Carmilla_Bridge_Builder_Panel', 'handle_action' ];
$panel = $theme ? 'carmilla_render_theme_builder_panel' : [ 'Carmilla_Bridge_Builder_Panel', 'render_panel' ];
$action = 'carmilla_' . $argv[1] . '_builder_';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = $_REQUEST = [
	$action . 'nonce' => wp_create_nonce( $action . 'action' ), 'builder_op' => 'preview',
	'target' => 'android', 'channel' => 'play',
];
ob_start();
$panel();
$html = ob_get_clean();
foreach ( [ 'MOCK_ONLY', 'play', 'shop.example.org', 'ماندهٔ اعتبار', 'پیش‌نمایش مشخصات' ] as $word ) {
	if ( false === strpos( $html, $word ) ) {
		throw new Exception( $word );
	}
}
$handle( [ 'builder_op' => 'pair' ] );
$bad = $handle( [ 'builder_op' => 'submit_job', 'target' => 'android', 'features' => [ 'not_purchased' ] ] );
if ( 'FEATURE_DENIED' !== $bad['code'] || $handle( [ 'builder_op' => 'preview', 'target' => 'ios' ] )['ok'] ) {
	throw new Exception( 'unexpected permissions' );
}
echo $argv[1] . " preview, feature denial and target denial OK\n";
$request = new WP_REST_Request( 'POST', '/carmilla/v1/api/builder/jobs' );
$request->set_header( 'Content-Type', 'application/json' );
$request->set_body( wp_json_encode( [ 'target' => 'android', 'features' => [ 'not_purchased' ] ] ) );
$response = rest_do_request( $request );
if ( 403 !== $response->get_status() || false === strpos( wp_json_encode( $response->get_data() ), 'FEATURE_DENIED' ) ) {
	throw new Exception( 'unexpected REST result ' . $response->get_status() );
}
echo "REST denied with 403\n";
