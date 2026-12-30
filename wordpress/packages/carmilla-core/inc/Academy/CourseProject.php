<?php
namespace Carmilla\Core\Academy;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CourseProject {
	private const FORMATS = [
		'txt' => 'text/plain',
		'pdf' => 'application/pdf',
		'png' => 'image/png',
		'jpg' => 'image/jpeg',
		'jpeg' => 'image/jpeg',
	];

	public static function register(): void {
		$path = '/api/academy/courses/(?P<id>\d+)/project';
		foreach ( [ '' => [ 'GET', 'POST' ], '/link' => [ 'POST' ], '/peers' => [ 'GET' ] ] as $suffix => $methods ) {
			$handlers = [];
			foreach ( $methods as $method ) {
				$handlers[] = [
					'methods' => $method,
					'permission_callback' => 'is_user_logged_in',
					'callback' => static function ( $request ) use ( $suffix, $method ) {
						$course = (int) $request->get_url_params()['id'];
						$user = get_current_user_id();
						if ( ! CourseCatalogService::is_course_accessible( $course, $user ) ) {
							return self::error( 403, 'ENROLLMENT_REQUIRED' );
						}
						if ( 'GET' === $method ) {
							return self::listing( $course, $user, '/peers' === $suffix );
						}
						if ( ! get_post_meta( $course, 'cb_requires_project', true ) ) {
							return self::error( 403, 'PROJECT_DISABLED' );
						}
						return self::submit( $request, $course, $user, '/link' === $suffix );
					},
				];
			}
			RestInfrastructure::register_route( $path . $suffix, $handlers );
		}
	}

	private static function error( int $status, string $code ) {
		return new \WP_Error( $code, 'امکان پردازش تکلیف وجود ندارد.', [ 'status' => $status ] );
	}

	private static function response( array $data, int $status = 200 ) {
		return new \WP_REST_Response( $data, $status, [ 'Cache-Control' => 'private, no-store' ] );
	}

	private static function rows(): array {
		$rows = get_option( 'cb_submissions', [] );
		return is_array( $rows ) ? $rows : [];
	}

	private static function listing( int $course, int $user, bool $peers ) {
		$list = [];
		foreach ( self::rows() as $row ) {
			unset( $row['privateRef'] );
			if ( $course !== (int) $row['courseId'] ) {
				continue;
			}
			$mine = $user === (int) $row['userId'];
			if ( ! $peers && $mine ) {
				return self::response( [ 'found' => true, 'submission' => $row ] );
			}
			if ( $peers && ! $mine && 'APPROVED' === ( $row['status'] ?? '' ) ) {
				unset( $row['mentorFeedback'] );
				$list[] = $row;
			}
		}
		return self::response( $peers ? $list : [ 'found' => false, 'submission' => null ] );
	}

	public static function may_comment( int $sid ): bool {
		foreach ( self::rows() as $row ) {
			if ( (int) $row['id'] === $sid ) {
				return 'APPROVED' === ( $row['status'] ?? '' )
					&& CourseCatalogService::is_course_accessible( (int) $row['courseId'], get_current_user_id() );
			}
		}
		return false;
	}

	private static function root(): string {
		$root = defined( 'CARMILLA_PROJECT_ROOT' ) ? realpath( CARMILLA_PROJECT_ROOT ) : false;
		if ( ! $root || ! is_dir( $root ) || ! wp_is_writable( $root ) || ( fileperms( $root ) & 0077 ) ) {
			return '';
		}
		foreach ( [ ABSPATH, WP_CONTENT_DIR, isset( $_SERVER['DOCUMENT_ROOT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : '' ] as $dir ) {
			$public = $dir ? realpath( $dir ) : false;
			if ( $public && 0 === strpos( $root . DIRECTORY_SEPARATOR, rtrim( $public, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR ) ) {
				return '';
			}
		}
		return $root;
	}

	private static function submit( $request, int $course, int $user, bool $link ) {
		$note = $request->get_param( 'note' );
		if ( null !== $note && ( ! is_string( $note ) || strlen( $note ) > 4000 ) ) {
			return self::error( 400, 'INVALID_NOTE' );
		}
		$note = null === $note ? null : sanitize_text_field( $note );
		if ( $link ) {
			$url = $request->get_json_params()['fileUrl'] ?? '';
			$parts = is_string( $url ) ? wp_parse_url( $url ) : false;
			if ( empty( $parts['host'] ) || 'https' !== ( $parts['scheme'] ?? '' ) || isset( $parts['user'] )
				|| strlen( $url ) > 2048 || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
				return self::error( 400, 'INVALID_URL' );
			}
			// External references are never fetched by the server.
			return self::store( $course, $user, esc_url_raw( $url, [ 'https' ] ), $note );
		}
		$file = $request->get_file_params()['file'] ?? [];
		if ( in_array( $file['error'] ?? null, [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true ) ) {
			return self::error( 413, 'PROJECT_TOO_LARGE' );
		}
		$tmp = $file['tmp_name'] ?? '';
		if ( UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $tmp ) || ! is_uploaded_file( $tmp ) || ! filesize( $tmp ) ) {
			return self::error( 400, 'INVALID_UPLOAD' );
		}
		if ( filesize( $tmp ) > 1048576 ) {
			return self::error( 413, 'PROJECT_TOO_LARGE' );
		}
		$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( ! isset( self::FORMATS[ $ext ] ) || ! class_exists( 'finfo' )
			|| self::FORMATS[ $ext ] !== ( new \finfo( FILEINFO_MIME_TYPE ) )->file( $tmp ) ) {
			return self::error( 415, 'INVALID_TYPE' );
		}
		$root = self::root();
		if ( ! $root ) {
			return self::error( 503, 'PRIVATE_STORAGE_REQUIRED' );
		}
		$clean = apply_filters( 'carmilla_project_scan', null, $tmp );
		if ( true !== $clean ) {
			return false === $clean ? self::error( 422, 'SCAN_REJECTED' ) : self::error( 503, 'SCAN_UNAVAILABLE' );
		}
		$token = bin2hex( random_bytes( 24 ) );
		$path = $root . '/' . $token;
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		$files = new \WP_Filesystem_Direct( null );
		if ( ! $files->move( $tmp, $path, false ) ) {
			return self::error( 503, 'PROJECT_STORAGE_ERROR' );
		}
		$url = add_query_arg( [ 'action' => 'carmilla_project', 'ref' => $token ], admin_url( 'admin-post.php' ) );
		$result = self::store( $course, $user, $url, $note, $token );
		if ( is_wp_error( $result ) ) {
			wp_delete_file( $path );
		}
		return $result;
	}

	private static function store( int $course, int $user, string $url, ?string $note, ?string $ref = null ) {
		global $wpdb;
		$lock = 'cb_project_' . md5( $wpdb->options );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 2)', $lock ) ) ) {
			return self::error( 409, 'PROJECT_BUSY' );
		}
		try {
			wp_cache_delete( $user, 'user_meta' );
			if ( ! CourseCatalogService::is_course_accessible( $course, $user ) ) {
				return self::error( 403, 'ENROLLMENT_REQUIRED' );
			}
			wp_cache_delete( 'cb_submissions', 'options' );
			wp_cache_delete( 'cb_submission_seq', 'options' );
			$rows = self::rows();
			$max = (int) get_option( 'cb_submission_seq', 0 );
			$old = null;
			foreach ( $rows as $i => $row ) {
				$max = max( $max, (int) $row['id'] );
				if ( (int) $row['courseId'] === $course && (int) $row['userId'] === $user ) {
					$old = $row;
					$slot = $i;
				}
			}
			if ( ! $old ) {
				update_option( 'cb_submission_seq', ++$max, false );
			}
			$entry = [
				'id' => $old['id'] ?? $max, 'courseId' => $course, 'userId' => $user,
				'fileUrl' => $url, 'note' => $note, 'status' => 'PENDING', 'mentorFeedback' => null,
				'submittedAt' => gmdate( 'c' ), 'reviewedAt' => null, 'userName' => wp_get_current_user()->display_name,
			];
			if ( $ref ) {
				$entry['privateRef'] = $ref;
			}
			if ( $old ) {
				$rows[ $slot ] = $entry;
			} else {
				$rows[] = $entry;
			}
			if ( ! update_option( 'cb_submissions', $rows, false ) && $old !== $entry ) {
				return self::error( 409, 'PROJECT_BUSY' );
			}
			if ( ! empty( $old['privateRef'] ) && preg_match( '/^[a-f0-9]{48}$/D', $old['privateRef'] ) && self::root() ) {
				wp_delete_file( self::root() . '/' . $old['privateRef'] );
			}
			unset( $entry['privateRef'] );
			return self::response( $entry, 201 );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	public static function download(): void {
		nocache_headers();
		header( 'Cache-Control: private, no-store' );
		$ref = filter_input( INPUT_GET, 'ref' );
		$user = get_current_user_id();
		$root = self::root();
		if ( $user && $root && is_string( $ref ) && preg_match( '/^[a-f0-9]{48}$/D', $ref ) ) {
			foreach ( self::rows() as $row ) {
				if ( $ref !== ( $row['privateRef'] ?? null ) ) {
					continue;
				}
				$course = (int) $row['courseId'];
				$allowed = current_user_can( 'manage_options' ) || (
					( $user === (int) $row['userId'] || 'APPROVED' === $row['status'] )
					&& CourseCatalogService::is_course_accessible( $course, $user )
				);
				$path = $root . '/' . $ref;
				if ( $allowed && CourseCatalogService::is_enabled() && is_file( $path ) && ! is_link( $path ) ) {
					header( 'X-Content-Type-Options: nosniff' );
					header( 'Content-Disposition: attachment; filename="project.bin"' );
					header( 'Content-Type: application/octet-stream' );
					// Stream exact bytes without buffering or transforming an attachment.
					$attachment = new \SplFileObject( $path, 'rb' );
					$attachment->fpassthru();
					exit;
				}
			}
		}
		status_header( 403 );
		exit;
	}
}

add_action( 'admin_post_carmilla_project', [ CourseProject::class, 'download' ] );
add_action( 'admin_post_nopriv_carmilla_project', [ CourseProject::class, 'download' ] );
