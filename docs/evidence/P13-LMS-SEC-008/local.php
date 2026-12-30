<?php
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'CARMILLA_LESSON_ROOT', '/tmp/qa-media' );
if ( PHP_SAPI === 'cli-server' ) {
	require '/var/www/html/wp-admin/admin-post.php';
}
