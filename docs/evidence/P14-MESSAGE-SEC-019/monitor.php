<?php
// Temporary MU plugin for the internal disposable network only.
if ( ! defined( 'ABSPATH' ) || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	return;
}
$mark = static function ( $kind ) {
	file_put_contents( '/tmp/qa019/events', $kind . "\n", FILE_APPEND | LOCK_EX );
};
add_filter( 'pre_wp_mail', static function () use ( $mark ) {
	$mark( 'mail' );
	return false;
}, PHP_INT_MAX );
add_filter( 'pre_http_request', static function ( $pre, $args, $url ) use ( $mark ) {
	// Count the static WooCommerce poll separately. Still deny the network call.
	$poll = 'https://woocommerce.com/wp-json/wccom/payment-gateway-suggestions/1.0/payment-method/promotions.json';
	if ( in_array( $url, [ $poll, $poll . '?locale=en_US', $poll . '?locale=fa_IR' ], true ) && 'GET' === $args['method'] && empty( $args['body'] ) && empty( $args['cookies'] ) && empty( $args['headers'] ) ) {
		$mark( 'poll' );
	} else {
		$mark( 'http' );
	}
	return new WP_Error( 'qa019_no_transport' );
}, PHP_INT_MAX, 3 );
add_action( 'action_scheduler_stored_action', static function () use ( $mark ) {
	$mark( 'queued' );
} );
add_filter( 'pre_schedule_event', static function ( $result, $event ) use ( $mark ) {
	if ( ! empty( $event->args ) ) {
		$mark( 'cron' );
	}
	return $result;
}, 10, 2 );
if ( 'cli' !== PHP_SAPI ) {
	ini_set( 'error_log', '/tmp/qa019/php.log' );
	ini_set( 'log_errors', '1' );
	add_filter( 'rest_pre_dispatch', static function ( $response, $server, $request ) use ( $mark ) {
		if ( str_starts_with( $request->get_route(), '/carmilla/v1/api/' ) ) {
			$mark( 'rest' );
		}
		return $response;
	}, 1, 3 );
}
