<?php
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) || 'cli-server' !== PHP_SAPI ) {
	exit( 1 );
}
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'CARMILLA_LESSON_ROOT', '/tmp/qa-media' );
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( '/wp-admin/admin-post.php' === $path ) {
	require '/var/www/html/wp-admin/admin-post.php';
} elseif ( in_array( $path, [ '/wp-content/themes/carmilla-theme/assets/js/course-learn.js', '/wp-content/plugins/carmilla-bridge/packages/carmilla-core/inc/Academy/course-learn.js' ], true ) ) {
	header( 'Content-Type: application/javascript' );
	readfile( '/var/www/html' . $path );
} else {
	$_SERVER['SCRIPT_NAME'] = '/index.php';
	require '/var/www/html/index.php';
}
