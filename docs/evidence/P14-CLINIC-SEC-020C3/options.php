<?php
if ( defined( 'ABSPATH' ) && getenv( 'CARMILLA_009B_DISPOSABLE' ) === 'yes' ) {
	add_filter( 'option_carmilla_license_claims', static function ( $claims ) {
		$claims['skus'] = [ 'sku_theme_base', 'sku_plugin_base', 'sku_psych' ];
		return $claims;
	} );
	add_filter( 'option_cb_manifest_features', static function () { return [ 'psych.tests' => true ]; } );
}
