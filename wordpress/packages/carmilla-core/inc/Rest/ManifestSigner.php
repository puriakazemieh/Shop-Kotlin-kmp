<?php
namespace Carmilla\Core\Rest;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class ManifestSigner {
    /**
     * Signs the complete v1 payload using the operator-provisioned site key.
     */
    public static function sign( array $payload ): array {
        $signers = CARMILLA_MANIFEST_SIGNERS;
        $config = is_array( $signers ) ? ( $signers[ get_current_blog_id() ] ?? null ) : null;
        $site_url = get_option( 'home' );
        $origin = is_string( $site_url ) ? self::normalize_origin( $site_url ) : null;
        if ( ! is_array( $config ) || null === $origin || ( $config['origin'] ?? null ) !== $origin
            || ( $config['tenantId'] ?? null ) !== $payload['tenantId']
            || ! is_string( $config['keyId'] ?? null )
            || ! preg_match( '/\A[A-Za-z0-9._-]{1,64}\z/', $config['keyId'] )
            || ! is_string( $config['secretKeyFile'] ?? null )
            || ! function_exists( 'sodium_crypto_sign_detached' ) ) {
            throw new \RuntimeException( 'Manifest signing unavailable.' );
        }

        $file = self::secret_file( $config['secretKeyFile'] );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPress.PHP.NoSilencedErrors.Discouraged -- Read only a local secret mount. A concurrent rotation must not expose the path in a PHP warning.
        $encoded = @file_get_contents( $file, false, null, 0, 89 );
        $secret = null;
        try {
            if ( ! is_string( $encoded ) || ! preg_match( '/\A[A-Za-z0-9_-]{86}(?:\r?\n)?\z/', $encoded ) ) {
                throw new \RuntimeException( 'Manifest signing unavailable.' );
            }
            $secret = sodium_base642bin( rtrim( $encoded, "\r\n" ), SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING );
            $message = self::canonical_payload( $payload );
            $signature = sodium_crypto_sign_detached( $message, $secret );
            if ( ! sodium_crypto_sign_verify_detached( $signature, $message, sodium_crypto_sign_publickey_from_secretkey( $secret ) ) ) {
                throw new \RuntimeException( 'Manifest signing unavailable.' );
            }
        } finally {
            if ( is_string( $secret ) ) {
                sodium_memzero( $secret );
            }
            if ( is_string( $encoded ) ) {
                sodium_memzero( $encoded );
            }
        }

        return [
            'algorithm' => 'Ed25519',
            'keyId' => $config['keyId'],
            'signature' => sodium_bin2base64( $signature, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING ),
        ];
    }

    /**
     * Canonical UTF-8 bytes consumed by the v1 KMP verifier.
     */
    public static function canonical_payload( array $payload ): string {
        unset( $payload['integrity'] );
        // Convert PHP associative arrays to JSON objects while retaining lists.
        $object = json_decode( json_encode( (object) $payload, JSON_THROW_ON_ERROR ), false, 512, JSON_THROW_ON_ERROR );
        return json_encode(
            self::sort_objects( $object ),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS
        );
    }

    private static function sort_objects( $value ) {
        if ( $value instanceof \stdClass ) {
            $fields = get_object_vars( $value );
            uksort( $fields, static function ( $left, $right ): int {
                return strcmp( iconv( 'UTF-8', 'UTF-16BE', (string) $left ), iconv( 'UTF-8', 'UTF-16BE', (string) $right ) );
            } );
            return (object) array_map( [ self::class, 'sort_objects' ], $fields );
        }
        if ( is_array( $value ) ) {
            return array_map( [ self::class, 'sort_objects' ], $value );
        }
        if ( is_float( $value ) ) {
            throw new \RuntimeException( 'Invalid v1 Manifest number.' );
        }
        return $value;
    }

    private static function normalize_origin( string $url ): ?string {
        $parts = wp_parse_url( $url );
        $scheme = strtolower( $parts['scheme'] ?? '' );
        $host = strtolower( $parts['host'] ?? '' );
        if ( '' === $host || ! in_array( $scheme, [ 'https', 'http' ], true )
            || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
            return null;
        }
        $port = $parts['port'] ?? ( 'https' === $scheme ? 443 : 80 );
        $default_port = 'https' === $scheme ? 443 : 80;
        return $scheme . '://' . $host . ( $port === $default_port ? '' : ':' . $port );
    }

    private static function secret_file( string $path ): string {
        $file = realpath( $path );
        if ( false === $file || ! is_file( $file ) || ! is_readable( $file ) ) {
            throw new \RuntimeException( 'Manifest signing unavailable.' );
        }
        $normalized = wp_normalize_path( $file );
        $document_root = getenv( 'DOCUMENT_ROOT' );
        foreach ( [ ABSPATH, $document_root ?: ABSPATH ] as $root ) {
            $directory = realpath( $root );
            if ( false === $directory || 0 === stripos( $normalized, trailingslashit( wp_normalize_path( $directory ) ) ) ) {
                throw new \RuntimeException( 'Manifest signing unavailable.' );
            }
        }
        return $file;
    }
}
