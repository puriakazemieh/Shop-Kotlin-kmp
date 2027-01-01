<?php
if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
wp_set_current_user( 1 );
$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( 1, time() + 90, 'logged_in' );
$claims = get_option( 'carmilla_license_claims' );
$settings = get_option( 'cb_manifest_features' );
[ $tid, $sid, $aid ] = get_option( 'carmilla_145_ids' );
try {
	foreach ( [ 'enabled', 'disabled', 'base', 'restored' ] as $state ) {
		$local = $claims;
		if ( 'base' === $state ) {
			$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base' ];
		}
		update_option( 'carmilla_license_claims', $local );
		update_option( 'cb_manifest_features', [ 'clinic.booking' => 'disabled' !== $state ] + $settings );
		$c = curl_init( 'http://127.0.0.1/?rest_route=/carmilla/v1/api/clinic/my-appointments' );
		curl_setopt_array( $c, [
			CURLOPT_HTTPHEADER => [ 'Host: localhost', 'X-WP-Nonce: ' . wp_create_nonce( 'wp_rest' ) ],
			CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
			CURLOPT_TIMEOUT => 10, CURLOPT_RETURNTRANSFER => true,
		] );
		$data = json_decode( curl_exec( $c ), true );
		$code = curl_getinfo( $c, CURLINFO_HTTP_CODE );
		$on = in_array( $state, [ 'enabled', 'restored' ], true );
		if ( ( $on ? 200 : 403 ) !== $code || ! is_array( $data ) || ( $on && [ $aid ] !== array_column( $data, 'id' ) ) ) {
			throw new RuntimeException( "$state $code unexpected response" );
		}
		echo "$state $code OK\n";
	}
} finally {
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
}
