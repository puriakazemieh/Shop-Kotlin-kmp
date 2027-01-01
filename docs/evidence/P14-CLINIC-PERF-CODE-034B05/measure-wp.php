<?php
/** Disposable, local WordPress only. Exercise PHP under the original 128 MiB cap. */
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	return;
}
ini_set( 'memory_limit', '128M' );
add_filter( 'rest_post_dispatch', static function ( $response, $server, $request ) {
	if ( 200 === $response->get_status() && preg_match( '#/messages/page/?$#', $request->get_route() ) ) {
		$response->header( 'X-Carmilla-Fixture-Peak-Memory', (string) memory_get_peak_usage( true ) );
	}
	return $response;
}, 999, 3 );
