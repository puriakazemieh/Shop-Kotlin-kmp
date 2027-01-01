<?php
/** Query counter on the status response of the disposable fixture only. */
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	return;
}
$legacy_queries = 0;
add_filter( 'query', static function ( string $sql ) use ( &$legacy_queries ): string {
	global $wpdb;
	if ( stripos( $sql, $wpdb->commentmeta ) !== false ) {
		++$legacy_queries;
	}
	return $sql;
} );
add_filter( 'rest_post_dispatch', static function ( $response, $server, $request ) use ( &$legacy_queries ) {
	if ( preg_match( '#/messaging-status/?$#', $request->get_route() ) ) {
		$response->header( 'X-Carmilla-Fixture-Commentmeta-Reads', (string) $legacy_queries );
	}
	return $response;
}, 999, 3 );
