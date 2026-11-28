<?php
namespace Carmilla\Core\Builder;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\BuilderPairingRestController', false ) ) {

/**
 * Canonical Shared REST Controller for Site Identity & App Builder Pairing.
 *
 * Part of Task P04-WPPLUGIN-CODE-033.
 */
class BuilderPairingRestController {

	private static bool $registered = false;

	public static function register_routes(): void {
		if ( self::$registered ) {
			return;
		}

		$server = function_exists( 'rest_get_server' ) ? rest_get_server() : null;
		if ( $server && is_object( $server ) ) {
			$routes = $server->get_routes();
			if ( ! empty( $routes[ '/' . RestInfrastructure::NAMESPACE . '/api/builder/identity' ] ) ) {
				self::$registered = true;
				return;
			}
		}

		self::$registered = true;
		$admin            = [ BuilderPairingService::class, 'can_manage_builder' ];

		RestInfrastructure::register_route( '/api/builder/identity', [
			'methods'             => 'GET',
			'callback'            => [ self::class, 'identity' ],
			'permission_callback' => $admin,
		] );

		RestInfrastructure::register_route( '/api/builder/pair', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'pair' ],
			'permission_callback' => $admin,
		] );

		RestInfrastructure::register_route( '/api/builder/verify', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'verify' ],
			'permission_callback' => $admin,
		] );

		RestInfrastructure::register_route( '/api/builder/rotate', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'rotate' ],
			'permission_callback' => $admin,
		] );

		RestInfrastructure::register_route( '/api/builder/revoke', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'revoke' ],
			'permission_callback' => $admin,
		] );
	}

	public static function identity(): \WP_REST_Response {
		return new \WP_REST_Response( BuilderPairingService::get_site_identity(), 200 );
	}

	public static function pair( \WP_REST_Request $request ): \WP_REST_Response {
		return self::to_response( BuilderPairingService::pair_with_runner( self::extract_params( $request ) ), 201, (string) $request->get_route() );
	}

	public static function verify( \WP_REST_Request $request ): \WP_REST_Response {
		return self::to_response( BuilderPairingService::verify_pairing_token( self::extract_params( $request ) ), 200, (string) $request->get_route() );
	}

	public static function rotate( \WP_REST_Request $request ): \WP_REST_Response {
		return self::to_response( BuilderPairingService::rotate_pairing_token(), 200, (string) $request->get_route() );
	}

	public static function revoke(): \WP_REST_Response {
		return new \WP_REST_Response( BuilderPairingService::revoke_pairing(), 200 );
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function extract_params( \WP_REST_Request $request ): array {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_params();
		}
		return is_array( $params ) ? $params : [];
	}

	/**
	 * @param mixed $res
	 */
	private static function to_response( $res, int $ok_status, string $path ): \WP_REST_Response {
		if ( is_wp_error( $res ) ) {
			$data   = $res->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
			return RestInfrastructure::error_response(
				(string) $res->get_error_code(),
				$res->get_error_message(),
				$status,
				$path
			);
		}
		return new \WP_REST_Response( $res, $ok_status );
	}
}

}
