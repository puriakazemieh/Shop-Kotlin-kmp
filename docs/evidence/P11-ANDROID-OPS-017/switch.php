<?php
// Only install inside the throwaway, isolated QA container.
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ||
	! in_array( $argv[1] ?? '', [ 'theme', 'plugin', 'both' ], true ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
switch_theme( 'plugin' === $argv[1] ? 'twentytwentyfour' : 'carmilla-theme' );
$plugin = 'carmilla-bridge/carmilla-bridge.php';
if ( 'theme' === $argv[1] ) {
	deactivate_plugins( $plugin );
} elseif ( is_wp_error( activate_plugin( $plugin ) ) ) {
	exit( 2 );
}
