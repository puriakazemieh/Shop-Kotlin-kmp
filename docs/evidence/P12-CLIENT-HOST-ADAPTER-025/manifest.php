<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
$mode = $argv[1];
$base = 'http://127.0.0.1/wp-json/carmilla/v1/';
$manifest = json_decode( file_get_contents( $base . 'client-manifest' ), true, 512, JSON_THROW_ON_ERROR );
if ( 1 !== $manifest['schemaVersion'] || 'WORDPRESS' !== $manifest['backendProfile']
	|| $mode !== $manifest['hostMode'] || $mode !== $manifest['providerMetadata']['mode']
	|| ! $manifest['providerMetadata']['wooCommerceActive'] ) {
	exit( 2 );
}
$list = json_decode( file_get_contents( $base . 'api/products' ), true, 512, JSON_THROW_ON_ERROR );
if ( 1 !== $list['totalElements'] || 1 !== count( $list['content'] ) ) {
	exit( 3 );
}
$row = $list['content'][0];
if ( 'QA25' !== $row['title'] || 450000 !== $row['minPrice'] || 450000 !== $row['maxPrice']
	|| true !== $row['inStock'] || (int) $argv[2] !== $row['id'] ) {
	exit( 4 );
}
echo "$mode HTTP PASS\n";
