<?php
namespace Carmilla\Core\Builder;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\BuilderJobRestController', false ) ) {

/**
 * Canonical Shared REST Controller for App Builder Jobs & Mock Artifacts.
 *
 * Part of Task P04-WORDPRESS-CODE-033A.
 */
class BuilderJobRestController {

	private static bool $registered = false;

	public static function register_routes(): void {
		if ( self::$registered ) {
			return;
		}

		$server = function_exists( 'rest_get_server' ) ? rest_get_server() : null;
		if ( $server && is_object( $server ) ) {
			$routes = $server->get_routes();
			if ( ! empty( $routes[ '/' . RestInfrastructure::NAMESPACE . '/api/builder/jobs' ] ) ) {
				self::$registered = true;
				return;
			}
		}

		self::$registered = true;
		$admin            = [ BuilderPairingService::class, 'can_manage_builder' ];

		RestInfrastructure::register_route( '/api/builder/jobs', [
			[
				'methods'             => 'POST',
				'callback'            => [ self::class, 'submit' ],
				'permission_callback' => $admin,
			],
			[
				'methods'             => 'GET',
				'callback'            => [ self::class, 'list_jobs' ],
				'permission_callback' => $admin,
			],
		] );

		RestInfrastructure::register_route( '/api/builder/jobs/(?P<job_id>[a-zA-Z0-9\-_]+)', [
			'methods'             => 'GET',
			'callback'            => [ self::class, 'status' ],
			'permission_callback' => $admin,
		] );

		RestInfrastructure::register_route( '/api/builder/jobs/(?P<job_id>[a-zA-Z0-9\-_]+)/retry', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'retry' ],
			'permission_callback' => $admin,
		] );

		RestInfrastructure::register_route( '/api/builder/jobs/(?P<job_id>[a-zA-Z0-9\-_]+)/cancel', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'cancel' ],
			'permission_callback' => $admin,
		] );

		RestInfrastructure::register_route( '/api/builder/jobs/(?P<job_id>[a-zA-Z0-9\-_]+)/mock-complete', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'mock_complete' ],
			'permission_callback' => $admin,
		] );

		RestInfrastructure::register_route( '/api/builder/jobs/(?P<job_id>[a-zA-Z0-9\-_]+)/artifact', [
			'methods'             => 'GET',
			'callback'            => [ self::class, 'artifact' ],
			'permission_callback' => $admin,
		] );
	}

	public static function submit( \WP_REST_Request $request ): \WP_REST_Response {
		$res    = BuilderJobService::submit_job( self::extract_params( $request ) );
		$status = ( is_array( $res ) && ! empty( $res['idempotentReplay'] ) ) ? 200 : 201;
		return self::to_response( $res, $status, (string) $request->get_route() );
	}

	public static function list_jobs( \WP_REST_Request $request ): \WP_REST_Response {
		$site_id = $request->get_param( 'siteId' );
		$res     = BuilderJobService::list_jobs( is_string( $site_id ) ? $site_id : null );
		if ( is_wp_error( $res ) ) {
			return self::to_response( $res, 200, (string) $request->get_route() );
		}
		return new \WP_REST_Response( [ 'jobs' => $res ], 200 );
	}

	public static function status( \WP_REST_Request $request ): \WP_REST_Response {
		$job_id = (string) $request->get_param( 'job_id' );
		return self::to_response(
			BuilderJobService::get_job_status( $job_id, self::extract_params( $request ) ),
			200,
			(string) $request->get_route()
		);
	}

	public static function retry( \WP_REST_Request $request ): \WP_REST_Response {
		$job_id = (string) $request->get_param( 'job_id' );
		return self::to_response(
			BuilderJobService::retry_job( $job_id, self::extract_params( $request ) ),
			200,
			(string) $request->get_route()
		);
	}

	public static function cancel( \WP_REST_Request $request ): \WP_REST_Response {
		$job_id = (string) $request->get_param( 'job_id' );
		return self::to_response(
			BuilderJobService::cancel_job( $job_id, self::extract_params( $request ) ),
			200,
			(string) $request->get_route()
		);
	}

	public static function mock_complete( \WP_REST_Request $request ): \WP_REST_Response {
		$job_id = (string) $request->get_param( 'job_id' );
		return self::to_response(
			BuilderJobService::mock_complete_job( $job_id, self::extract_params( $request ) ),
			200,
			(string) $request->get_route()
		);
	}

	public static function artifact( \WP_REST_Request $request ): \WP_REST_Response {
		$job_id = (string) $request->get_param( 'job_id' );
		return self::to_response(
			BuilderJobService::get_artifact_download( $job_id, self::extract_params( $request ) ),
			200,
			(string) $request->get_route()
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function extract_params( \WP_REST_Request $request ): array {
		$json = $request->get_json_params();
		$all  = $request->get_params();
		$merged = is_array( $all ) ? $all : [];
		if ( is_array( $json ) ) {
			$merged = array_merge( $merged, $json );
		}
		return $merged;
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
