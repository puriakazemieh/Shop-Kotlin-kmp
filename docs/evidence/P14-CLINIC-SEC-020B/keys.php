<?php
// Disposable environment only. Keys are generated independently in a private tmpfs.
if ( defined( 'ABSPATH' ) && getenv( 'CARMILLA_009B_DISPOSABLE' ) === 'yes' && ! is_file( '/tmp/qa020-missing' ) ) {
	define( 'CARMILLA_CLINIC_ACTIVE_KEY', 'test-a' );
	define( 'CARMILLA_CLINIC_KEYS', [ 'test-a' => trim( file_get_contents( '/dev/shm/qa020-key' ) ) ] );
}
