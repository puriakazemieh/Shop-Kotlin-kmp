<?php
namespace Carmilla\Core\Builder;

use Carmilla\Core\Entitlement\FeatureToggleService;
use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\BuilderPairingService', false ) ) {

/**
 * Shared Site Identity, App Builder Pairing & Fake Runner Contract Service.
 *
 * Provides versioned site identity, host provenance ('theme'|'plugin'|'co-install'),
 * SSRF/origin allowlist validation, token hashing & rotation, anti-replay nonce
 * tracking, and independent builder target entitlement checks without storing
 * native signing credentials on WordPress.
 *
 * Build job request/status/cancel/download belong to P04-WORDPRESS-CODE-033A.
 *
 * Part of Task P04-WPPLUGIN-CODE-033.
 */
class BuilderPairingService {

	public const CONTRACT_VERSION   = 1;
	public const OPT_SITE_ID        = 'carmilla_builder_site_id';
	public const OPT_PAIRING_STATE  = 'carmilla_builder_pairing';
	public const OPT_PAIRING_AUDIT  = 'carmilla_builder_pairing_audit';
	public const TOKEN_TTL_SECONDS  = 86400;

	public static function can_manage_builder(): bool {
		return current_user_can( 'manage_options' )
			|| current_user_can( 'manage_carmilla_integrations' );
	}

	/**
	 * Returns persistent site identity & host provenance (no secrets).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_site_identity(): array {
		$site_id = (string) get_option( self::OPT_SITE_ID, '' );
		if ( '' === $site_id ) {
			$site_id = self::generate_uuid_v4();
			update_option( self::OPT_SITE_ID, $site_id );
		}

		$provider = RestInfrastructure::get_provider_metadata();
		$builders = class_exists( FeatureToggleService::class )
			? FeatureToggleService::get_builders_state()
			: [];

		$pairing = get_option( self::OPT_PAIRING_STATE, null );
		$status  = is_array( $pairing ) ? (string) ( $pairing['status'] ?? 'UNPAIRED' ) : 'UNPAIRED';

		return [
			'contractVersion' => self::CONTRACT_VERSION,
			'siteId'          => $site_id,
			'siteUrl'         => self::normalize_url( function_exists( 'get_site_url' ) ? get_site_url() : '' ),
			'hostMode'        => $provider['mode'],
			'backendProfile'  => 'WORDPRESS',
			'themeVersion'    => $provider['themeVersion'],
			'pluginVersion'   => $provider['pluginVersion'],
			'pairingStatus'   => $status,
			'pairedOrigin'    => ( is_array( $pairing ) && 'PAIRED' === $status ) ? ( $pairing['origin'] ?? null ) : null,
			'builders'        => $builders,
		];
	}

	/**
	 * Checks whether a specific builder target ('android'|'ios'|'pwa'|'desktop')
	 * is independently entitled and enabled (separate from domain features).
	 */
	public static function is_builder_target_allowed( string $target ): bool {
		$target = strtolower( trim( $target ) );
		if ( ! class_exists( FeatureToggleService::class ) ) {
			return false;
		}
		$state = FeatureToggleService::get_builders_state();
		return ! empty( $state[ $target ]['entitled'] ) && ! empty( $state[ $target ]['enabled'] );
	}

	/**
	 * Validates runner origin against strict SSRF & allowlist rules.
	 *
	 * @return array{ok: bool, code: string, origin: string, message: string}
	 */
	public static function validate_runner_origin( string $origin ): array {
		$origin = trim( $origin );
		if ( '' === $origin ) {
			return [ 'ok' => false, 'code' => 'INVALID_ORIGIN', 'origin' => '', 'message' => 'آدرس runner الزامی است.' ];
		}

		// Allow explicit fake runner scheme for P04 contract testing
		if ( 0 === strpos( $origin, 'fake://' ) ) {
			$host = substr( $origin, 7 );
			if ( preg_match( '/^[a-zA-Z0-9.\-]+$/', $host ) ) {
				return [ 'ok' => true, 'code' => 'ALLOWED_FAKE', 'origin' => $origin, 'message' => '' ];
			}
			return [ 'ok' => false, 'code' => 'INVALID_ORIGIN', 'origin' => $origin, 'message' => 'آدرس fake runner نامعتبر است.' ];
		}

		$parts = wp_parse_url( $origin );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return [ 'ok' => false, 'code' => 'INVALID_ORIGIN', 'origin' => $origin, 'message' => 'فرمت origin نامعتبر است.' ];
		}

		$scheme = strtolower( (string) $parts['scheme'] );
		$host   = strtolower( (string) $parts['host'] );

		// Block cloud metadata & private LAN SSRF targets (allow localhost/127.0.0.1 only for local test runner)
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			if ( '127.0.0.1' !== $host && '::1' !== $host ) {
				return [ 'ok' => false, 'code' => 'SSRF_BLOCKED', 'origin' => $origin, 'message' => 'دسترسی به IP داخلی یا متادیتا مجاز نیست.' ];
			}
		}

		if ( 'http' === $scheme && ! in_array( $host, [ 'localhost', '127.0.0.1' ], true ) ) {
			return [ 'ok' => false, 'code' => 'INSECURE_ORIGIN', 'origin' => $origin, 'message' => 'فقط HTTPS یا localhost برای runner مجاز است.' ];
		}
		if ( ! in_array( $scheme, [ 'https', 'http' ], true ) ) {
			return [ 'ok' => false, 'code' => 'UNTRUSTED_ORIGIN', 'origin' => $origin, 'message' => 'پروتکل origin مجاز نیست.' ];
		}

		$default_allowlist = [ 'localhost', '127.0.0.1', 'builder.carmilla.local', 'runner.carmilla.local' ];
		$custom_allowlist  = apply_filters( 'carmilla_builder_allowed_origins', $default_allowlist );
		if ( ! in_array( $host, (array) $custom_allowlist, true ) ) {
			return [ 'ok' => false, 'code' => 'UNTRUSTED_ORIGIN', 'origin' => $origin, 'message' => 'این origin در فهرست مجاز builder نیست.' ];
		}

		$normalized = $scheme . '://' . $host . ( isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '' );
		return [ 'ok' => true, 'code' => 'ALLOWED', 'origin' => $normalized, 'message' => '' ];
	}

	/**
	 * Pairs the current host with a fake/allowlisted runner and issues a one-time-returned token.
	 * Only the SHA-256 hash of the token is persisted.
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function pair_with_runner( array $params ) {
		$origin_check = self::validate_runner_origin( (string) ( $params['runnerOrigin'] ?? 'fake://runner.local' ) );
		if ( empty( $origin_check['ok'] ) ) {
			self::record_audit( 'pair_rejected', [ 'code' => $origin_check['code'], 'origin' => (string) ( $params['runnerOrigin'] ?? '' ) ] );
			return new \WP_Error( $origin_check['code'], $origin_check['message'], [ 'status' => 403 ] );
		}

		if ( ! empty( $params['target'] ) && ! self::is_builder_target_allowed( (string) $params['target'] ) ) {
			self::record_audit( 'pair_target_denied', [ 'target' => (string) $params['target'] ] );
			return new \WP_Error( 'TARGET_NOT_ENTITLED', 'حق استفاده از این هدف ساخت فعال نیست.', [ 'status' => 403 ] );
		}

		$identity = self::get_site_identity();
		$raw_tok  = 'cmb_' . bin2hex( random_bytes( 24 ) );
		$now      = time();
		$record   = [
			'status'       => 'PAIRED',
			'siteId'       => $identity['siteId'],
			'siteUrl'      => $identity['siteUrl'],
			'hostMode'     => $identity['hostMode'],
			'origin'       => $origin_check['origin'],
			'tokenHash'    => hash( 'sha256', $raw_tok ),
			'issuedAt'     => $now,
			'expiresAt'    => $now + self::TOKEN_TTL_SECONDS,
			'usedNonces'   => [],
			'runnerMode'   => ( 0 === strpos( $origin_check['origin'], 'fake://' ) ) ? 'fake-runner' : 'remote-runner',
		];
		update_option( self::OPT_PAIRING_STATE, $record );
		self::record_audit( 'paired', [ 'hostMode' => $identity['hostMode'], 'origin' => $origin_check['origin'] ] );

		return [
			'status'          => 'PAIRED',
			'contractVersion' => self::CONTRACT_VERSION,
			'siteId'          => $identity['siteId'],
			'siteUrl'         => $identity['siteUrl'],
			'hostMode'        => $identity['hostMode'],
			'origin'          => $origin_check['origin'],
			'runnerMode'      => $record['runnerMode'],
			'pairingToken'    => $raw_tok,
			'expiresAt'       => gmdate( 'c', $record['expiresAt'] ),
		];
	}

	/**
	 * Verifies an incoming runner/pairing request (token, site binding, origin, anti-replay nonce).
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function verify_pairing_token( array $params ) {
		$record = get_option( self::OPT_PAIRING_STATE, null );
		if ( ! is_array( $record ) || 'PAIRED' !== ( $record['status'] ?? '' ) ) {
			return new \WP_Error( 'PAIRING_REVOKED', 'اتصال فعال یافت نشد یا لغو شده است.', [ 'status' => 401 ] );
		}

		if ( time() > (int) ( $record['expiresAt'] ?? 0 ) ) {
			return new \WP_Error( 'TOKEN_EXPIRED', 'توکن اتصال منقضی شده است.', [ 'status' => 401 ] );
		}

		$token = (string) ( $params['pairingToken'] ?? '' );
		if ( '' === $token || ! hash_equals( (string) ( $record['tokenHash'] ?? '' ), hash( 'sha256', $token ) ) ) {
			self::record_audit( 'verify_invalid_token', [] );
			return new \WP_Error( 'INVALID_TOKEN', 'توکن اتصال نامعتبر است.', [ 'status' => 401 ] );
		}

		$req_site = self::normalize_url( (string) ( $params['siteUrl'] ?? '' ) );
		if ( '' === $req_site || $req_site !== (string) ( $record['siteUrl'] ?? '' ) ) {
			self::record_audit( 'verify_cross_site_rejected', [ 'reqSite' => $req_site ] );
			return new \WP_Error( 'CROSS_SITE_REJECTED', 'اتصال سایت دیگر با این توکن مجاز نیست.', [ 'status' => 403 ] );
		}

		$req_origin = trim( (string) ( $params['origin'] ?? '' ) );
		if ( '' === $req_origin || $req_origin !== (string) ( $record['origin'] ?? '' ) ) {
			self::record_audit( 'verify_origin_mismatch', [ 'reqOrigin' => $req_origin ] );
			return new \WP_Error( 'ORIGIN_MISMATCH', 'تغییر origin مجاز نیست.', [ 'status' => 403 ] );
		}

		$nonce = trim( (string) ( $params['nonce'] ?? '' ) );
		if ( '' === $nonce ) {
			return new \WP_Error( 'MISSING_NONCE', 'شناسه یکتا (nonce) الزامی است.', [ 'status' => 400 ] );
		}

		$used = isset( $record['usedNonces'] ) && is_array( $record['usedNonces'] ) ? $record['usedNonces'] : [];
		if ( in_array( $nonce, $used, true ) ) {
			self::record_audit( 'verify_replay_rejected', [ 'nonce' => substr( $nonce, 0, 8 ) ] );
			return new \WP_Error( 'TOKEN_REPLAY_REJECTED', 'درخواست تکراری (replay) رد شد.', [ 'status' => 409 ] );
		}

		$used[] = $nonce;
		if ( count( $used ) > 50 ) {
			$used = array_slice( $used, -50 );
		}
		$record['usedNonces'] = $used;
		update_option( self::OPT_PAIRING_STATE, $record );

		return [
			'verified' => true,
			'siteId'   => $record['siteId'],
			'hostMode' => RestInfrastructure::get_provider_mode(),
			'origin'   => $record['origin'],
		];
	}

	/**
	 * Rotates the pairing token while keeping the paired origin, invalidating prior tokens.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function rotate_pairing_token() {
		$record = get_option( self::OPT_PAIRING_STATE, null );
		if ( ! is_array( $record ) || 'PAIRED' !== ( $record['status'] ?? '' ) ) {
			return new \WP_Error( 'NOT_PAIRED', 'اتصال فعالی برای چرخش توکن وجود ندارد.', [ 'status' => 400 ] );
		}
		return self::pair_with_runner( [ 'runnerOrigin' => $record['origin'] ] );
	}

	/**
	 * Revokes pairing without deleting site data or domain metadata.
	 *
	 * @return array<string, mixed>
	 */
	public static function revoke_pairing(): array {
		$record = get_option( self::OPT_PAIRING_STATE, null );
		if ( is_array( $record ) ) {
			$record['status']     = 'REVOKED';
			$record['tokenHash']  = '';
			$record['usedNonces'] = [];
			update_option( self::OPT_PAIRING_STATE, $record );
		}
		self::record_audit( 'revoked', [] );
		return [ 'status' => 'REVOKED' ];
	}

	/**
	 * @param array<string, mixed> $context
	 */
	private static function record_audit( string $event, array $context ): void {
		$log = get_option( self::OPT_PAIRING_AUDIT, [] );
		if ( ! is_array( $log ) ) {
			$log = [];
		}
		$log[] = [
			'event'     => $event,
			'context'   => $context,
			'timestamp' => gmdate( 'c' ),
		];
		if ( count( $log ) > 50 ) {
			$log = array_slice( $log, -50 );
		}
		update_option( self::OPT_PAIRING_AUDIT, $log );
	}

	private static function normalize_url( string $url ): string {
		$url = strtolower( trim( $url ) );
		$url = preg_replace( '#^https?://#', '', $url ) ?: $url;
		return rtrim( $url, '/' );
	}

	private static function generate_uuid_v4(): string {
		$data    = random_bytes( 16 );
		$data[6] = chr( ord( $data[6] ) & 0x0f | 0x40 );
		$data[8] = chr( ord( $data[8] ) & 0x3f | 0x80 );
		return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $data ), 4 ) );
	}
}

}
