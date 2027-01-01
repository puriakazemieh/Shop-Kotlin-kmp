<?php
if ( defined( 'ABSPATH' ) && getenv( 'CARMILLA_009B_DISPOSABLE' ) === 'yes' ) {
 add_filter( 'option_WPLANG', static function () {return 'fa_IR';} );
 add_filter( 'option_carmilla_license_claims', static function ( $v ) { $v['skus']=['sku_theme_base','sku_plugin_base','sku_academy'];return $v;} );
 add_filter( 'option_cb_manifest_features', static function () {return ['academy.core'=>true,'academy.courses'=>true];} );
}
