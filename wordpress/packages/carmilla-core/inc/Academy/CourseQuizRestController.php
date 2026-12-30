<?php
namespace Carmilla\Core\Academy;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\CourseQuizRestController', false ) ) {

/**
 * Canonical Shared REST Controller for Academy Quizzes & Certificates.
 *
 * Part of Task P04-WORDPRESS-CODE-027B.
 */
class CourseQuizRestController {

	private static bool $registered = false;

	public static function register_routes(): void {
		if ( self::$registered ) {
			return;
		}

		$server = function_exists( 'rest_get_server' ) ? rest_get_server() : null;
		if ( $server && is_object( $server ) ) {
			$routes = $server->get_routes();
			if ( ! empty( $routes[ '/' . RestInfrastructure::NAMESPACE . '/api/academy/certificates' ] ) ) {
				self::$registered = true;
				return;
			}
		}

		self::$registered = true;
		RestInfrastructure::register_route( '/api/admin/courses/certificates/(?P<num>[A-Za-z0-9-]{1,80})/revoke', [
			'methods' => 'POST',
			'permission_callback' => static function () {
				return current_user_can( 'manage_options' );
			},
			'callback' => static function ( $request ) {
				$ok = CourseQuizService::revoke( (string) $request->get_url_params()['num'] );
				return new \WP_REST_Response( [ 'revoked' => $ok ], $ok ? 200 : 404 );
			},
		] );
		$login            = [ self::class, 'require_login' ];
		$admin            = [ CourseCatalogService::class, 'can_manage_courses' ];

		RestInfrastructure::register_route( '/api/courses/certificates/verify/(?P<num>[A-Za-z0-9\-]+)', [
			'methods'             => 'GET',
			'callback'            => [ self::class, 'verify_certificate' ],
			'permission_callback' => '__return_true',
		] );

		RestInfrastructure::register_route( '/api/academy/courses/(?P<id>\d+)/quiz', [
			'methods'             => 'GET',
			'callback'            => [ self::class, 'get_quiz' ],
			'permission_callback' => $login,
		] );

		RestInfrastructure::register_route( '/api/academy/courses/(?P<id>\d+)/quiz/submit', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'submit_quiz' ],
			'permission_callback' => $login,
		] );

		RestInfrastructure::register_route( '/api/academy/lessons/(?P<lid>\d+)/quiz', [
			'methods'             => 'GET',
			'callback'            => [ self::class, 'lesson_quiz' ],
			'permission_callback' => $login,
		] );

		RestInfrastructure::register_route( '/api/academy/lessons/(?P<lid>\d+)/quiz/submit', [
			'methods'             => 'POST',
			'callback'            => [ self::class, 'lesson_quiz_submit' ],
			'permission_callback' => $login,
		] );

		RestInfrastructure::register_route( '/api/academy/certificates', [
			'methods'             => 'GET',
			'callback'            => [ self::class, 'certificates' ],
			'permission_callback' => $login,
		] );

		RestInfrastructure::register_route( '/api/admin/courses/(?P<id>\d+)/quiz', [
			'methods'             => [ 'PUT', 'POST' ],
			'callback'            => [ self::class, 'admin_upsert_quiz' ],
			'permission_callback' => $admin,
		] );
	}

	public static function require_login(): bool {
		return is_user_logged_in();
	}

	public static function get_quiz( \WP_REST_Request $request ) {
		return self::to_response( CourseQuizService::get_course_quiz( (int) $request['id'], get_current_user_id() ), 200, (string) $request->get_route() );
	}

	public static function submit_quiz( \WP_REST_Request $request ) {
		$body = (array) $request->get_json_params();
		if ( array_key_exists( 'answers', $body ) && ! is_array( $body['answers'] ) ) {
			return self::to_response( new \WP_Error( 'INVALID_ANSWERS', 'پاسخ معتبر نیست.', [ 'status' => 400 ] ), 400, (string) $request->get_route() );
		}
		$answers = $body['answers'] ?? [];
		return self::to_response( CourseQuizService::submit_course_quiz( (int) $request['id'], get_current_user_id(), $answers ), 200, (string) $request->get_route() );
	}

	public static function lesson_quiz( \WP_REST_Request $request ) {
		return self::to_response( CourseQuizService::get_lesson_quiz( (int) $request['lid'], get_current_user_id() ), 200, (string) $request->get_route() );
	}

	public static function lesson_quiz_submit( \WP_REST_Request $request ) {
		$body = (array) $request->get_json_params();
		if ( array_key_exists( 'answers', $body ) && ! is_array( $body['answers'] ) ) {
			return self::to_response( new \WP_Error( 'INVALID_ANSWERS', 'پاسخ معتبر نیست.', [ 'status' => 400 ] ), 400, (string) $request->get_route() );
		}
		$answers = $body['answers'] ?? [];
		return self::to_response( CourseQuizService::submit_lesson_quiz( (int) $request['lid'], get_current_user_id(), $answers ), 200, (string) $request->get_route() );
	}

	public static function certificates(): \WP_REST_Response {
		return new \WP_REST_Response( CourseQuizService::list_certificates( get_current_user_id() ), 200 );
	}

	public static function verify_certificate( \WP_REST_Request $request ): \WP_REST_Response {
		return new \WP_REST_Response(
			CourseQuizService::verify_certificate( (string) $request->get_url_params()['num'] ),
			200, [ 'Cache-Control' => 'no-store' ]
		);
	}

	public static function admin_upsert_quiz( \WP_REST_Request $request ) {
		return self::to_response( CourseQuizService::upsert_course_quiz( (int) $request['id'], $request->get_params() ), 200, (string) $request->get_route() );
	}

	/**
	 * @param mixed $res
	 */
	private static function to_response( $res, int $ok_status, string $path ): \WP_REST_Response {
		if ( is_wp_error( $res ) ) {
			$data   = $res->get_error_data();
			$status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
			$response = RestInfrastructure::error_response(
				(string) $res->get_error_code(),
				$res->get_error_message(),
				$status,
				$path
			);
		} else {
			$response = new \WP_REST_Response( $res, $ok_status );
		}
		$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
		return $response;
	}
}

$verify_page = static function () {
	nocache_headers();
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'Cache-Control: no-store' );
	header( 'Referrer-Policy: no-referrer' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	$number = filter_input( INPUT_POST, 'number' );
	?>
	<!doctype html>
	<html lang="fa" dir="rtl"><head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>استعلام گواهی دوره</title>
	<style>
	body{background:#f5f7fa;color:#182a43;font:1rem/1.9 Tahoma,sans-serif;padding:1rem}
	main{margin:8vh auto;max-width:28rem;padding:1.5rem;background:white;border:1px solid #d5dce6;border-radius:1rem}
	h1{font-size:1.4rem;margin-top:0}
	input,button{box-sizing:border-box;width:100%;padding:.65rem;font:inherit;border:1px solid #7688a0;border-radius:.5rem;margin:.4rem 0}
	button{background:#145e54;color:white;cursor:pointer}
	</style></head>
	<body><main>
	<h1>استعلام گواهی دوره</h1>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php?action=carmilla_verify' ) ); ?>">
	<label for="number">شماره گواهی</label>
	<input id="number" name="number" dir="ltr" required maxlength="80" autocomplete="off">
	<button type="submit">بررسی اعتبار</button>
	</form>
	<?php if ( is_string( $number ) ) : ?>
		<?php $result = CourseQuizService::verify_certificate( trim( $number ) ); ?>
		<p role="status">
		<?php if ( $result['valid'] ) : ?>
			گواهی معتبر است. <?php echo esc_html( $result['courseTitle'] ); ?>
			<br>تاریخ صدور <bdi><?php echo esc_html( substr( (string) $result['issuedAt'], 0, 10 ) ); ?></bdi>
		<?php else : ?>
			اعتبار گواهی تأیید نشد.
		<?php endif; ?>
		</p>
	<?php endif; ?>
	</main></body></html>
	<?php
	exit;
};
add_action( 'admin_post_carmilla_verify', $verify_page );
add_action( 'admin_post_nopriv_carmilla_verify', $verify_page );
unset( $verify_page );
}
