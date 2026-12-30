<?php
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit;
}
require '/core/inc/Privacy/PrivacyManager.php';
Carmilla\Core\Privacy\PrivacyManager::boot();
add_filter( 'pre_wp_mail', function ( $skip, $args ) {
	if ( preg_match( '~http://127\.0\.0\.1/wp-login\.php\?action=confirmaction[^\s<>]+~', $args['message'], $m ) ) {
		update_option( 'fixture_confirmation', $m[0], false );
	}
	return ! get_option( 'fixture_mail_failure' );
}, 10, 2 );
