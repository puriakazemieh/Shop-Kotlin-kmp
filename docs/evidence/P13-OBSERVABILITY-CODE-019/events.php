<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$tenant = sanitize_key( (string) get_option( 'cb_manifest_tenant_id', 'local-default' ) );
$base = [ 'client' => 'web', 'tenantId' => $tenant, 'consent' => true, 'name' => 'academy_view' ];
$option = 'cb_telemetry_aggregate_v1';
$original = get_option( $option, null );
function event19( $data, $expected, $origin = 'http://localhost' ) {
	$c = curl_init( 'http://127.0.0.1/wp-json/carmilla/v1/telemetry/events' );
	curl_setopt_array( $c, [ CURLOPT_HTTPHEADER => [ 'Host: localhost', 'Origin: ' . $origin, 'Content-Type: application/json' ],
		CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => wp_json_encode( $data ), CURLOPT_TIMEOUT => 8 ] );
	curl_exec( $c );
	$status = curl_getinfo( $c, CURLINFO_HTTP_CODE );
	if ( $status !== $expected ) {
		throw new RuntimeException( "HTTP $status expected $expected" );
	}
}
try {
	delete_option( $option );
	event19( [ 'consent' => false ] + $base, 400 );
	event19( [ 'tenantId' => 'invalid' ] + $base, 400 );
	event19( [ 'name' => 'academy_secret' ] + $base, 400 );
	event19( $base, 403, 'https://example.invalid' );
	$want = [];
	foreach ( [ 'view', 'enroll', 'start', 'complete', 'quiz', 'certificate' ] as $name ) {
		event19( [ 'name' => 'academy_' . $name, 'extra' => 'PrivateName', 'score' => 33 ] + $base, 202 );
		$want[ gmdate( 'Y-m-d' ) . "|$tenant|web|academy_" . $name ] = 1;
	}
	wp_cache_delete( 'notoptions', 'options' );
	wp_cache_delete( $option, 'options' );
	if ( get_option( $option ) !== $want ) {
		throw new RuntimeException( 'Unexpected aggregate' );
	}
	echo "6 counters, 4 rejections, redaction OK\n";
} finally {
	delete_option( $option );
	if ( null !== $original ) {
		update_option( $option, $original, false );
	}
}
