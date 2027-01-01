<?php
if ( defined( 'ABSPATH' ) && 'cli' !== PHP_SAPI && getenv( 'CARMILLA_009B_DISPOSABLE' ) === 'yes' ) {
	add_filter( 'option_carmilla_license_claims', static function ( $claims ) {
		$claims['skus'][] = 'sku_psych';
		return $claims;
	} );
	add_filter( 'option_cb_manifest_features', static function ( $features ) {
		$features['psych.tests'] = true;
		return $features;
	} );
}
