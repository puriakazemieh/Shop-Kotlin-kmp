<?php
if ( defined( 'ABSPATH' ) && getenv( 'CARMILLA_009B_DISPOSABLE' ) === 'yes' ) {
	$ring = [ 'test-b' => trim( file_get_contents( '/dev/shm/qa020-key-b' ) ) ];
	if ( ! is_file( '/tmp/qa020-retired' ) ) {
		$ring['test-a'] = trim( file_get_contents( '/dev/shm/qa020-key' ) );
	}
	define( 'CARMILLA_CLINIC_ACTIVE_KEY', is_file( '/tmp/qa020-rotated' ) ? 'test-b' : 'test-a' );
	define( 'CARMILLA_CLINIC_KEYS', $ring );
	unset( $ring );
}
