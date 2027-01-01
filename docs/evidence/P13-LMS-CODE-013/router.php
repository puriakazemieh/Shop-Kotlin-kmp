<?php
if ( PHP_SAPI !== 'cli-server' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
define( 'CARMILLA_PROJECT_ROOT', '/tmp/project-test' );
if ( '/wp-admin/admin-post.php' === parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) ) {
	require '/tmp/router.php';
	return;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require '/var/www/html/wp-load.php';
add_filter( 'carmilla_project_scan', static function ( $verdict, $path ) {
	$body = file_get_contents( $path );
	return "clean\n" === $body ? true : ( "reject\n" === $body ? false : null );
}, 10, 2 );
require '/tmp/router.php';
