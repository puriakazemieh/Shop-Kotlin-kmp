<?php
namespace Carmilla\Core\Clinic;

use Carmilla\Core\Entitlement\FeatureLifecycleService;
use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/ClinicalStorage.php';

if ( ! class_exists( __NAMESPACE__ . '\SessionMessages', false ) ) {
final class SessionMessages {
	public static function routes(): void {
		if ( ! FeatureLifecycleService::is_in_artifact_ceiling( 'clinic.consultation' ) ) {
			return;
		}

		$patient = '/api/clinic/therapists/(?P<id>\d+)';
		$staff   = '/api/admin/therapists/(?P<id>\d+)/patients/(?P<uid>\d+)';
		$args    = [
			'methods'             => 'GET,POST',
			'permission_callback' => [ AppointmentBookingRestController::class, 'require_login' ],
			'callback'            => [ self::class, 'dispatch' ],
		];
		foreach ( [ $patient, $staff ] as $path ) {
			RestInfrastructure::register_route( $path . '/messages', $args );
			RestInfrastructure::register_route( $path . '/messages/page', [ 'methods' => 'GET' ] + $args );
			RestInfrastructure::register_route( $path . '/messages/file', [ 'callback' => [ SessionFiles::class, 'dispatch' ] ] + $args );
		}
		RestInfrastructure::register_route( $patient . '/messaging-status', [ 'methods' => 'GET' ] + $args );
	}

	public static function root(): string {
		$root = defined( 'CARMILLA_CLINIC_PRIVATE_ROOT' ) ? realpath( CARMILLA_CLINIC_PRIVATE_ROOT ) : false;
		if ( ! $root || ! is_dir( $root ) || ! wp_is_writable( $root ) || ( fileperms( $root ) & 0077 ) ) {
			return '';
		}
		foreach ( [ ABSPATH, WP_CONTENT_DIR, sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ?? '' ) ) ] as $dir ) {
			$public = $dir ? realpath( $dir ) : false;
			if ( $public && str_starts_with( $root . DIRECTORY_SEPARATOR, rtrim( $public, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR ) ) {
				return '';
			}
		}
		return $root;
	}

	public static function appointment( array $params ): int {
		// The entitlement alias must not override a site-level messaging opt-out.
		$features = get_option( 'cb_manifest_features', [] );
		if ( ! is_array( $features ) || empty( $features['clinic.messaging'] ) ) {
			return 0;
		}
		$patient = (int) ( $params['uid'] ?? get_current_user_id() );
		$tid     = (int) $params['id'];
		if ( $patient < 1 || $tid < 1 || ( isset( $params['uid'] ) && $patient === get_current_user_id() )
			|| ! \Carmilla_Kernel::is_feature_active( 'clinic.messaging' ) ) {
			return 0;
		}
		$ids = get_posts( [
			'post_type' => 'cb_appointment', 'post_status' => 'publish', 'fields' => 'ids',
			'numberposts' => 51, 'meta_query' => [
				[ 'key' => 'cb_user_id', 'value' => $patient ],
				[ 'key' => 'cb_therapist_id', 'value' => $tid ],
				[ 'key' => 'cb_status', 'value' => 'CONFIRMED' ],
			],
		] );
		$match = 0;
		if ( count( $ids ) > 50 ) {
			return 0;
		}
		foreach ( $ids as $id ) {
			if ( (int) get_post_meta( $id, 'cb_user_id', true ) === $patient
				&& (int) get_post_meta( $id, 'cb_therapist_id', true ) === $tid && SessionAccess::deadline( $id ) ) {
				if ( $match ) {
					return 0;
				}
				$match = $id;
			}
		}
		return $match;
	}

	public static function response( $data = null, int $status = 404 ): \WP_REST_Response {
		$r = new \WP_REST_Response( $data ?? [ 'message' => 'در دسترس نیست.' ], $status );
		$r->header( 'Cache-Control', 'private, no-store' );
		$r->header( 'X-Content-Type-Options', 'nosniff' );
		return $r;
	}

	public static function dispatch( \WP_REST_Request $request ): \WP_REST_Response {
		$params = $request->get_url_params();
		$id = self::appointment( $params );
		$root = self::root();
		if ( ! $id || ! $root ) {
			return self::response();
		}
		if ( str_ends_with( rtrim( $request->get_route(), '/' ), '/messaging-status' ) ) {
			return self::response( [
				'therapistId' => (int) $params['id'],
				'active' => true,
				'freeMessagesRemaining' => 0,
				'messagePageSchemaVersion' => 1,
			], 200 );
		}
		if ( ! ClinicalStorage::available() ) {
			return self::response( null, 503 );
		}
		$page = str_ends_with( rtrim( $request->get_route(), '/' ), '/messages/page' );
		$limit = 50;
		$before = null;
		if ( $page ) {
			$query = $request->get_query_params();
			$limit = filter_var( $query['limit'] ?? '50', FILTER_VALIDATE_INT, [
				'options' => [ 'min_range' => 1, 'max_range' => 100 ],
			] );
			$cursor = $query['cursor'] ?? null;
			if ( false === $limit || ( null !== $cursor && ( ! is_string( $cursor )
				|| ! preg_match( '/^([1-9][0-9]{0,18}):([1-9][0-9]{0,2})$/D', $cursor, $parts )
				|| (string) $id !== $parts[1] || (int) $parts[2] > 200 ) ) ) {
				return self::response( null, 400 );
			}
			if ( null !== $cursor ) {
				$before = (int) $parts[2];
			}
		}
		$write = 'POST' === $request->get_method();
		if ( $write ) {
			$data = $request->get_json_params();
			if ( ! is_array( $data ) || [ 'body' ] !== array_keys( $data ) || ! is_string( $data['body'] )
				|| strlen( $data['body'] ) > 4096 || $request->get_file_params() ) {
				return self::response( null, 400 );
			}
			$body = sanitize_textarea_field( $data['body'] );
			if ( '' === $body ) {
				return self::response( null, 400 );
			}
		}
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		$files = new \WP_Filesystem_Direct( null );
		$dir = $root . '/messages-' . get_current_blog_id() . '-' . $id;
		if ( is_link( $dir ) || ( ! $files->is_dir( $dir ) && ! $files->mkdir( $dir, 0700 ) ) ) {
			return self::response( null, 503 );
		}
		// Exclusive directory creation serializes readers and writers. Never overwrite old messages.
		$lock = $dir . '/busy';
		if ( ! $files->mkdir( $lock, 0700 ) ) {
			return self::response( null, 409 );
		}
		try {
			if ( ! SessionAccess::deadline( $id ) ) {
				return self::response();
			}
			$rows = [];
			for ( $seq = 1; $seq <= 200; ++$seq ) {
				$file = $dir . '/' . $seq . '.json';
				if ( is_link( $file ) ) {
					return self::response();
				}
				if ( ! $files->exists( $file ) ) {
					break;
				}
				if ( ! $write && ! $page ) {
					$row = ClinicalStorage::open( (string) $files->get_contents( $file ), basename( $dir ) . '/' . basename( $file ) );
					if ( ! is_array( $row ) || $seq !== ( $row['id'] ?? 0 ) ) {
						return self::response( null, 503 );
					}
					$rows[] = $row;
				}
			}
			if ( $page ) {
				if ( null !== $before && $before >= $seq ) {
					return self::response( null, 400 );
				}
				$end = ( $before ?? $seq ) - 1;
				$start = max( 1, $end - $limit + 1 );
				for ( $position = $start; $position <= $end; ++$position ) {
					$name = $position . '.json';
					$row = ClinicalStorage::open( (string) $files->get_contents( $dir . '/' . $name ), basename( $dir ) . '/' . $name );
					if ( ! is_array( $row ) || $position !== ( $row['id'] ?? 0 ) ) {
						return self::response( null, 503 );
					}
					$rows[] = $row;
				}
				return self::response( [
					'items' => $rows,
					'nextCursor' => $start > 1 ? $id . ':' . $start : null,
					'schemaVersion' => 1,
				], 200 );
			}
			if ( ! $write ) {
				return self::response( $rows, 200 );
			}
			if ( $seq > 200 ) {
				return self::response( null, 429 );
			}
			$row = [
				'id' => $seq, 'senderType' => isset( $params['uid'] ) ? 'THERAPIST' : 'PATIENT',
				'body' => $body, 'createdAt' => gmdate( 'c' ),
			];
			$temp = $lock . '/pending';
			$sealed = ClinicalStorage::seal( $row, basename( $dir ) . '/' . basename( $file ) );
			if ( null === $sealed || ! $files->put_contents( $temp, $sealed, 0600 ) || ! $files->move( $temp, $file, false ) ) {
				return self::response( null, 503 );
			}
			return self::response( $row, 201 );
		} finally {
			$files->delete( $lock . '/pending' );
			$files->rmdir( $lock );
		}
	}
}
}
