<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/tmp/test11.php';
wp_update_user( [ 'ID' => $uid, 'user_email' => wp_generate_uuid4() . '@example.invalid' ] );
update_user_meta( $uid, 'carmilla_academy_mail_1', 'qa' );
$count = 0;
add_filter( 'pre_wp_mail', static function () use ( &$count ) {
	++$count;
	return true;
} );
$claims = get_option( 'carmilla_license_claims' );
$settings = get_option( 'cb_manifest_features' );
try {
	foreach ( [ 'on', 'off', 'base', 'missing' ] as $state ) {
		$local = $claims;
		if ( 'base' === $state ) {
			$local['skus'] = [ 'sku_theme_base', 'sku_plugin_base' ];
		}
		if ( 'missing' === $state ) {
			delete_option( 'carmilla_license_claims' );
		} else {
			update_option( 'carmilla_license_claims', $local );
		}
		update_option( 'cb_manifest_features', [ 'academy.courses' => 'off' !== $state ] + $settings );
		do_action( 'carmilla_academy_notify', $uid, $other, 'enrolled', 0, 0, 'qa' );
		if ( 1 !== $count ) {
			throw new RuntimeException( $state . ' notification' );
		}
		if ( 'on' !== $state ) {
			$c = curl_init( "http://127.0.0.1:8190/wp-json/carmilla/v1/api/academy/courses/$other/quiz/submit" );
			curl_setopt_array( $c, [
				CURLOPT_HTTPHEADER => [ 'Host: localhost', 'Content-Type: application/json', 'X-WP-Nonce: ' . $nonce ],
				CURLOPT_COOKIE => LOGGED_IN_COOKIE . '=' . $_COOKIE[ LOGGED_IN_COOKIE ],
				CURLOPT_POSTFIELDS => '{"answers":[0,1,0],"score":100}',
				CURLOPT_TIMEOUT => 8, CURLOPT_RETURNTRANSFER => true,
			] );
			curl_exec( $c );
			$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
			if ( 403 !== $status ) {
				throw new RuntimeException( "$state HTTP $status" );
			}
		}
		echo "$state OK\n";
	}
} finally {
	update_option( 'carmilla_license_claims', $claims );
	update_option( 'cb_manifest_features', $settings );
}
