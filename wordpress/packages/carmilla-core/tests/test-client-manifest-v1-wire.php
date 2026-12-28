<?php
/**
 * Verifies the public v1 Manifest projection independently of the WordPress resolver.
 * The resolver fixture includes internal flags and legacy aliases from a live site.
 */

namespace Carmilla\Core\Catalog {
    class CapabilityResolver {
        public static $features = [];

        public static function resolve_effective( array $args ): array {
            return self::$features;
        }
    }
}

namespace {
    use Carmilla\Core\Catalog\CapabilityResolver;
    use Carmilla\Core\Rest\RestInfrastructure;

    define( 'ABSPATH', __DIR__ );
    require_once __DIR__ . '/../inc/Rest/RestInfrastructure.php';

    $expected_features = [
        'content.blog'        => true,
        'commerce.core'       => true,
        'commerce.physical'   => true,
        'commerce.digital'    => false,
        'academy.core'        => false,
        'academy.quiz'        => false,
        'academy.certificate' => false,
        'clinic.booking'      => false,
        'clinic.messaging'    => false,
        'psych.tests'         => false,
        'wallet'              => false,
        'admin.mobile'        => false,
    ];

    CapabilityResolver::$features = [
        'theme.base'       => true,
        'shop'             => true,
        'content.core'     => true,
        'content.blog'     => true,
        'commerce.core'    => true,
        'commerce.cart'    => true,
        'commerce.physical' => true,
        'commerce.digital' => false,
        'wallet'           => '1',
    ];

    $payload = RestInfrastructure::get_manifest_payload();
    $actual  = $payload['features'];
    ksort( $actual );
    ksort( $expected_features );
    if ( 1 !== $payload['schemaVersion'] || $expected_features !== $actual ) {
        fwrite( STDERR, 'FAIL: The v1 response must contain only v1 boolean flags, with missing or malformed flags disabled.' . PHP_EOL );
        fwrite( STDERR, json_encode( $actual, JSON_PRETTY_PRINT ) . PHP_EOL );
        exit( 1 );
    }

    // The internal alias can still differ from the effective v1 ID.
    CapabilityResolver::$features['commerce.core'] = false;
    CapabilityResolver::$features['commerce.physical'] = false;
    $disabled_payload = RestInfrastructure::get_manifest_payload();
    if ( false !== $disabled_payload['features']['commerce.core'] ||
        false !== $disabled_payload['features']['commerce.physical'] ||
        true !== CapabilityResolver::$features['shop'] ) {
        fwrite( STDERR, 'FAIL: Projection must preserve the effective disabled flags and leave legacy aliases available internally.' . PHP_EOL );
        exit( 1 );
    }

    echo 'PASS: v1 wire IDs, boolean values, fail-closed defaults, feature-off and internal alias isolation.' . PHP_EOL;
}
