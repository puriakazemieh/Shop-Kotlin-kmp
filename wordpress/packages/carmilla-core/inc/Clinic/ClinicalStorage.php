<?php
namespace Carmilla\Core\Clinic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\ClinicalStorage', false ) ) {
final class ClinicalStorage {
	private static function key( $id ): ?string {
		if ( ! is_string( $id ) || ! preg_match( '/\A[A-Za-z0-9_-]{1,48}\z/', $id )
			|| ! defined( 'CARMILLA_CLINIC_KEYS' ) || ! is_array( CARMILLA_CLINIC_KEYS )
			|| ! function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' )
			|| ! function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_decrypt' ) ) {
			return null;
		}
		$hex = CARMILLA_CLINIC_KEYS[ $id ] ?? null;
		return is_string( $hex ) && preg_match( '/\A[a-fA-F0-9]{64}\z/', $hex ) ? hex2bin( $hex ) : null;
	}

	public static function available(): bool {
		return defined( 'CARMILLA_CLINIC_ACTIVE_KEY' ) && null !== self::key( CARMILLA_CLINIC_ACTIVE_KEY );
	}

	private static function binding( string $id, string $context ): string {
		return 'carmilla-clinic-v1:' . get_current_blog_id() . ':' . $id . ':' . $context;
	}

	public static function seal( array $data, string $context ): ?string {
		if ( ! self::available() ) {
			return null;
		}
		try {
			$id = CARMILLA_CLINIC_ACTIVE_KEY;
			$json = wp_json_encode( $data );
			if ( false === $json ) {
				return null;
			}
			$nonce = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
			$cipher = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $json, self::binding( $id, $context ), $nonce, self::key( $id ) );
			return 'v1.' . $id . '.' . sodium_bin2base64( $nonce . $cipher, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING );
		} catch ( \Throwable $error ) {
			return null;
		}
	}

	public static function open( string $stored, string $context ): ?array {
		$parts = explode( '.', $stored, 3 );
		if ( 3 !== count( $parts ) || 'v1' !== $parts[0] ) {
			return null;
		}
		$key = self::key( $parts[1] );
		if ( null === $key ) {
			return null;
		}
		try {
			$bytes = sodium_base642bin( $parts[2], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING );
			$size = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
			$json = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
				substr( $bytes, $size ), self::binding( $parts[1], $context ), substr( $bytes, 0, $size ), $key
			);
			$data = false === $json ? null : json_decode( $json, true );
			return is_array( $data ) ? $data : null;
		} catch ( \Throwable $error ) {
			return null;
		}
	}
}
}
