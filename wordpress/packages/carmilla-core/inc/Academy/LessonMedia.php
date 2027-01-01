<?php
namespace Carmilla\Core\Academy;

defined( 'ABSPATH' ) || exit;

/** Serve only staged media. Never fetch or redirect to a stored lesson URL. */
final class LessonMedia {
	private const TYPES = [ 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mp3' => 'audio/mpeg', 'pdf' => 'application/pdf', 'vtt' => 'text/vtt' ];

	private static function file( int $course, string $source ): ?string {
		if ( ! defined( 'CARMILLA_LESSON_ROOT' ) || ! CARMILLA_LESSON_ROOT || '' === $source ) {
			return null;
		}
		$root = realpath( CARMILLA_LESSON_ROOT );
		$ext = strtolower( pathinfo( (string) wp_parse_url( $source, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
		if ( ! $root || ! isset( self::TYPES[ $ext ] ) ) {
			return null;
		}
		$path = $root . '/' . get_current_blog_id() . '/' . $course . '/' . hash( 'sha256', $source ) . '.' . $ext;
		if ( $path !== realpath( $path ) || ! is_file( $path ) || ! is_readable( $path ) ) {
			return null;
		}
		foreach ( [ ABSPATH, WP_CONTENT_DIR, $_SERVER['DOCUMENT_ROOT'] ?? '' ] as $public ) {
			if ( $public && realpath( $public ) && 0 === strpos( $path, rtrim( realpath( $public ), '/' ) . '/' ) ) {
				return null;
			}
		}
		return $path;
	}

	private static function signature( int $user, int $lesson, int $slot, int $until, string $source ): string {
		$fields = [ 'v1', get_current_blog_id(), $user, $lesson, $slot, $until, hash( 'sha256', $source ) ];
		return hash_hmac( 'sha256', implode( '|', $fields ), wp_salt( 'auth' ) );
	}

	/** Slot zero is the video. Supplemental files are numbered from one. */
	public static function link( int $user, int $lesson, int $slot, string $source ): ?string {
		[ $course ] = CourseCatalogService::decode_lesson( $lesson );
		if ( $user < 1 || get_current_user_id() !== $user || ! self::file( $course, $source ) ) {
			return null;
		}
		$url = admin_url( 'admin-post.php' );
		if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) && 'local' !== wp_get_environment_type() ) {
			return null;
		}
		$ttl = min( 300, max( 1, (int) apply_filters( 'carmilla_media_ttl', 120 ) ) );
		$until = time() + $ttl;
		return add_query_arg( [
			'action' => 'carmilla_lesson', 'lesson' => $lesson, 'slot' => $slot, 'until' => $until,
			'proof' => self::signature( $user, $lesson, $slot, $until, $source ),
		], $url );
	}

	/** Only expose a track that the lesson DTO already permits this viewer to read. */
	public static function captions( array $lesson ): string {
		$tracks = [];
		foreach ( $lesson['resourceFiles'] ?? [] as $file ) {
			if ( ! empty( $file['url'] ) && preg_match( '/(?:^|\.)([a-z]{2,3}(?:-[a-z]{2})?)\.vtt$/iD', $file['name'] ?? '', $match ) ) {
				$tracks[ strtolower( $match[1] ) ] = $file['url'];
			}
		}
		return $tracks ? (string) wp_json_encode( $tracks ) : '';
	}

	private static function stop( int $code ): void {
		status_header( $code );
		exit;
	}

	public static function serve(): void {
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Content-Type-Options: nosniff' );
		$user = (int) \Carmilla\Core\Rest\RestInfrastructure::authenticate_bearer( get_current_user_id() );
		$lesson = (int) filter_input( INPUT_GET, 'lesson', FILTER_VALIDATE_INT );
		$slot = filter_input( INPUT_GET, 'slot', FILTER_VALIDATE_INT );
		$until = (int) filter_input( INPUT_GET, 'until', FILTER_VALIDATE_INT );
		$proof = filter_input( INPUT_GET, 'proof', FILTER_UNSAFE_RAW );
		if ( ! $user || $lesson < 1 || ! is_int( $slot ) || $slot < 0 || $until <= time() || $until > time() + 300
			|| ! is_string( $proof ) || ! preg_match( '/^[a-f0-9]{64}$/D', $proof )
			|| ( ! is_ssl() && 'local' !== wp_get_environment_type() ) ) {
			self::stop( 403 );
		}
		if ( ! in_array( $_SERVER['REQUEST_METHOD'], [ 'GET', 'HEAD' ], true ) ) {
			self::stop( 405 );
		}
		[ $course, $index ] = CourseCatalogService::decode_lesson( $lesson );
		$row = CourseCatalogService::parse_lessons( $course )[ $index ] ?? null;
		if ( ! $row || $row['free'] ) {
			self::stop( 403 );
		}
		$files = array_values( (array) get_post_meta( $course, 'cb_lesson_files_' . $index, true ) );
		$source = $slot ? ( $files[ $slot - 1 ]['url'] ?? '' ) : $row['url'];
		if ( ! is_string( $source ) || ! hash_equals( self::signature( $user, $lesson, $slot, $until, $source ), $proof )
			|| ! CourseCatalogService::is_course_accessible( $course, $user ) ) {
			self::stop( 403 );
		}
		$path = self::file( $course, $source );
		if ( ! $path || ! filesize( $path ) ) {
			self::stop( 404 );
		}
		$size = filesize( $path );
		$start = 0;
		$end = $size - 1;
		header( 'Accept-Ranges: bytes' );
		if ( isset( $_SERVER['HTTP_RANGE'] ) ) {
			$range = $_SERVER['HTTP_RANGE'];
			if ( ! preg_match( '/^bytes=(\d*)-(\d*)$/D', $range, $parts ) || '' === $parts[1] . $parts[2] ) {
				header( "Content-Range: bytes */$size" );
				self::stop( 416 );
			}
			if ( '' === $parts[1] ) {
				$start = max( 0, $size - (int) $parts[2] );
			} else {
				$start = (int) $parts[1];
				$end = '' === $parts[2] ? $end : min( $end, (int) $parts[2] );
			}
			if ( $start > $end ) {
				header( "Content-Range: bytes */$size" );
				self::stop( 416 );
			}
			status_header( 206 );
			header( "Content-Range: bytes $start-$end/$size" );
		}
		$stream = fopen( $path, 'rb' );
		if ( ! $stream || 0 !== fseek( $stream, $start ) ) {
			self::stop( 500 );
		}
		$length = $end - $start + 1;
		header( 'Content-Type: ' . self::TYPES[ pathinfo( $path, PATHINFO_EXTENSION ) ] );
		header( 'Content-Length: ' . $length );
		if ( $slot && 'vtt' !== pathinfo( $path, PATHINFO_EXTENSION ) ) {
			header( 'Content-Disposition: attachment' );
		}
		if ( 'GET' === $_SERVER['REQUEST_METHOD'] ) {
			while ( $length > 0 && ! connection_aborted() ) {
				$chunk = fread( $stream, min( 65536, $length ) );
				if ( false === $chunk || '' === $chunk ) {
					break;
				}
				echo $chunk;
				$length -= strlen( $chunk );
			}
		}
		fclose( $stream );
		exit;
	}
}

add_action( 'admin_post_carmilla_lesson', [ LessonMedia::class, 'serve' ] );
add_action( 'admin_post_nopriv_carmilla_lesson', [ LessonMedia::class, 'serve' ] );
