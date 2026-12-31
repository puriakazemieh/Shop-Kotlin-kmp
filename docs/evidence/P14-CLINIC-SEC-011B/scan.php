<?php
if ( defined( 'ABSPATH' ) && 'yes' === getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	add_filter( 'carmilla_clinic_file_scan', static function ( $result, $path ) {
		$bytes = file_get_contents( $path );
		return "allow\n" === $bytes ? true : ( "deny\n" === $bytes ? false : null );
	}, 10, 2 );
}
