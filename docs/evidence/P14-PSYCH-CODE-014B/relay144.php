<?php
if ( 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) || 'cli' !== PHP_SAPI ) {
	exit( 1 );
}
$req = json_decode( stream_get_contents( STDIN ), true );
$ch = curl_init( 'http://127.0.0.1:8190/' . ltrim( $req['path'], '/' ) );
$headers = [ 'Host: localhost' ];
foreach ( [ 'cookie', 'x-wp-nonce', 'content-type', 'range' ] as $name ) {
	if ( isset( $req['headers'][ $name ] ) ) {
		$headers[] = $name . ': ' . $req['headers'][ $name ];
	}
}
curl_setopt_array( $ch, [ CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 12 ] );
if ( isset( $req['body'] ) ) {
	curl_setopt( $ch, CURLOPT_POSTFIELDS, $req['body'] );
}
$raw = curl_exec( $ch );
if ( false === $raw ) {
	exit( 2 );
}
$info = curl_getinfo( $ch );
$out = [];
foreach ( explode( "\r\n", substr( $raw, 0, $info['header_size'] ) ) as $line ) {
	$pair = explode( ': ', $line, 2 );
	if ( in_array( strtolower( $pair[0] ), [ 'content-type', 'cache-control', 'content-range', 'accept-ranges', 'location' ], true ) ) {
		$out[ strtolower( $pair[0] ) ] = $pair[1];
	}
}
echo json_encode( [ 'status' => $info['http_code'], 'headers' => $out, 'body' => base64_encode( substr( $raw, $info['header_size'] ) ) ] );
