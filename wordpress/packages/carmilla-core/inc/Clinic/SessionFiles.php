<?php
namespace Carmilla\Core\Clinic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\SessionFiles', false ) ) {
final class SessionFiles {
	private const FORMATS = [ 'txt' => 'text/plain', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'pdf' => 'application/pdf' ];
	private const CLEANUP = 'carmilla_expire_session_file';

	private static function path( int $id, string $role ): string {
		$root = SessionMessages::root();
		if ( ! $root || $id < 1 || ! in_array( $role, [ 'patient', 'therapist' ], true ) ) {
			return '';
		}
		return $root . '/attachment-' . get_current_blog_id() . '-' . $id . '-' . $role;
	}

	private static function files(): \WP_Filesystem_Direct {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		return new \WP_Filesystem_Direct( null );
	}

	public static function expire( int $id, string $role ): void {
		$path = self::path( $id, $role );
		if ( ! $path || is_link( $path ) || ! is_file( $path ) ) {
			return;
		}
		$files = self::files();
		if ( ! $files->mkdir( $path . '.busy', 0700 ) ) {
			wp_schedule_single_event( time() + 60, self::CLEANUP, [ $id, $role ] );
			return;
		}
		try {
			$data = ClinicalStorage::open( (string) $files->get_contents( $path ), basename( $path ) );
			if ( ! isset( $data['expiresAt'] ) ) {
				wp_schedule_single_event( time() + HOUR_IN_SECONDS, self::CLEANUP, [ $id, $role ] );
				return;
			}
			if ( $data['expiresAt'] <= time() ) {
				$files->delete( $path );
			}
		} finally {
			$files->rmdir( $path . '.busy' );
		}
	}

	public static function dispatch( \WP_REST_Request $request ): \WP_REST_Response {
		$params = $request->get_url_params();
		$id = SessionMessages::appointment( $params );
		$write = 'POST' === $request->get_method();
		// POST deposits a file for the opposite participant. GET only reads the other side.
		$role = isset( $params['uid'] ) === $write ? 'therapist' : 'patient';
		$path = self::path( $id, $role );
		if ( ! $path || is_link( $path ) ) {
			return SessionMessages::response();
		}
		$files = self::files();
		if ( ! ClinicalStorage::available() ) {
			return SessionMessages::response( null, 503 );
		}
		$lock = $path . '.busy';
		if ( ! $files->mkdir( $lock, 0700 ) ) {
			return SessionMessages::response( null, 409 );
		}
		try {
			if ( $files->exists( $path ) ) {
				$data = ClinicalStorage::open( (string) $files->get_contents( $path ), basename( $path ) );
				if ( ! isset( $data['expiresAt'] ) ) {
					return SessionMessages::response( null, 503 );
				}
				if ( $data['expiresAt'] > time() ) {
					if ( $write ) {
						return SessionMessages::response( null, 409 );
					}
					return SessionAccess::deadline( $id ) ? SessionMessages::response( $data, 200 ) : SessionMessages::response();
				}
				$files->delete( $path );
			}
			if ( ! $write ) {
				return SessionMessages::response();
			}
			$uploads = $request->get_file_params();
			$file = $uploads['file'] ?? [];
			$tmp = $file['tmp_name'] ?? '';
			if ( in_array( $file['error'] ?? null, [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true ) ) {
				return SessionMessages::response( null, 413 );
			}
			if ( 1 !== count( $uploads ) || UPLOAD_ERR_OK !== ( $file['error'] ?? null )
				|| ! is_string( $tmp ) || ! is_uploaded_file( $tmp ) || ! filesize( $tmp ) ) {
				return SessionMessages::response( null, 400 );
			}
			if ( filesize( $tmp ) > 1048576 ) {
				return SessionMessages::response( null, 413 );
			}
			$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
			$mime = self::FORMATS[ $ext ] ?? '';
			if ( ! $mime || ! class_exists( 'finfo' ) || $mime !== ( new \finfo( FILEINFO_MIME_TYPE ) )->file( $tmp ) ) {
				return SessionMessages::response( null, 415 );
			}
			try {
				$clean = apply_filters( 'carmilla_clinic_file_scan', null, $tmp );
			} catch ( \Throwable $error ) {
				$clean = null;
			}
			if ( true !== $clean ) {
				return SessionMessages::response( null, false === $clean ? 422 : 503 );
			}
			$expiry = SessionAccess::deadline( $id );
			$bytes = $files->get_contents( $tmp );
			if ( ! $expiry || ! $bytes ) {
				return SessionMessages::response();
			}
			$meta = [ 'mime' => $mime, 'expiresAt' => $expiry ];
			$data = $meta + [ 'base64' => base64_encode( $bytes ) ];
			$sealed = ClinicalStorage::seal( $data, basename( $path ) );
			if ( null === $sealed || ! wp_schedule_single_event( $expiry, self::CLEANUP, [ $id, $role ] )
				|| ! $files->put_contents( $lock . '/pending', $sealed, 0600 )
				|| ! $files->move( $lock . '/pending', $path, false ) ) {
				return SessionMessages::response( null, 503 );
			}
			return SessionMessages::response( $meta, 201 );
		} finally {
			$files->delete( $lock . '/pending' );
			$files->rmdir( $lock );
		}
	}

	public static function register(): void {
		add_action( self::CLEANUP, [ self::class, 'expire' ], 10, 2 );
	}
}
SessionFiles::register();
}
