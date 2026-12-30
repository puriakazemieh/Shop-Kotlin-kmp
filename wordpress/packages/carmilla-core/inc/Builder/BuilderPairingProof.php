<?php
namespace Carmilla\Core\Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\\BuilderPairingProof', false ) ) {
	final class BuilderPairingProof {
		/** Server-side adapter. Supply a project-specific pairing secret, never an app signing key. */
		public static function sign( string $project, string $source, string $nonce,
			#[\SensitiveParameter]
			string $secret ): array {
			if ( ! BuilderPairingService::can_manage_builder() || strlen( $secret ) < 32 ||
				! preg_match( '/^[a-zA-Z0-9_-]{1,128}$/D', $project ) ||
				! preg_match( '/^[a-f0-9]{64}$/D', $nonce ) ||
				! in_array( $source, [ 'theme', 'plugin' ], true ) ) {
				return [];
			}
			$identity = BuilderPairingService::get_site_identity();
			$mode     = $identity['hostMode'];
			$url      = untrailingslashit( get_site_url() );
			if ( ! in_array( $mode, [ $source, 'co-install' ], true ) || 0 !== strpos( $url, 'https://' ) ) {
				return [];
			}
			$body = wp_json_encode( [ 'builder/v1/pair', $project, $source, $identity['siteId'], $url, $mode, $nonce ], JSON_UNESCAPED_SLASHES );
			if ( false === $body ) {
				return [];
			}
			return [
				'body' => $body,
				'mac'  => hash_hmac( 'sha256', $body, $secret ),
			];
		}
	}
}
