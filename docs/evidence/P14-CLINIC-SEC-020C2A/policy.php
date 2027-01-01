<?php
// CLI only. The standalone policy test loads the kernel before its WP stubs.
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
require 'wordpress/packages/carmilla-core/tests/test-privacymanager-policy-content.php';
