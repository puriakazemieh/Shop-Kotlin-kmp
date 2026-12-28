<?php
declare(strict_types=1);

use Carmilla\Core\Rest\ManifestSigner;

define( 'ABSPATH', __DIR__ . '/' );
$root = dirname( __DIR__, 3 );
require $root . '/wordpress/packages/carmilla-core/inc/Rest/ManifestSigner.php';

$fixture = json_decode(
    file_get_contents( dirname( __DIR__ ) . '/P03-MANIFEST-CODE-029A/manifest-signing-v1.json' ),
    false,
    512,
    JSON_THROW_ON_ERROR
);
foreach ( $fixture->cases as $case ) {
    if ( ManifestSigner::canonical_payload( get_object_vars( $case->payload ) ) !== $case->canonicalUtf8 ) {
        throw new RuntimeException( "Canonical bytes differ for {$case->id}." );
    }
    echo "PASS {$case->id}: canonical bytes match 029A fixture\n";
}

$probe = ManifestSigner::canonical_payload( [ 'probe' => $fixture->encodingProbe->value ] );
if ( $probe !== '{"probe":' . $fixture->encodingProbe->canonicalUtf8 . '}' ) {
    throw new RuntimeException( 'Canonical encoding probe differs.' );
}
echo "PASS canonical encoding probe\n";
