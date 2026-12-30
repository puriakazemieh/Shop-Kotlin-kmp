<?php
namespace Carmilla\Core\Academy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\CourseQuizService', false ) ) {

/**
 * Canonical Shared Course Quiz & Certificate Service.
 *
 * Centralizes quiz parsing, server-side scoring (without leaking answers),
 * duplicate attempt/certificate control, and certificate verification using
 * existing meta/option keys (cb_quiz, cb_pass_score, cb_lesson_quiz_{idx},
 * cb_quiz_passed_{id}, cb_lquiz_passed_{cid}_{idx}, cb_certs, cb_cert_index).
 *
 * Part of Task P04-WORDPRESS-CODE-027B.
 */
class CourseQuizService {

	/**
	 * Parse a line-based quiz: «question? | opt | opt* | opt».
	 * Option `correct` flags are only exposed when $reveal is true.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function parse_quiz_lines( string $raw, bool $reveal ): array {
		$lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ?: [] ) );
		$out   = [];
		$i     = 0;
		foreach ( $lines as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			$text  = (string) array_shift( $parts );
			if ( '' === $text || empty( $parts ) ) {
				continue;
			}
			$options = [];
			$correct = null;
			foreach ( $parts as $oi => $opt ) {
				$is_correct = ( false !== strpos( $opt, '*' ) ) || ( false !== strpos( $opt, '✓' ) );
				if ( $is_correct ) {
					$correct = $oi;
				}
				$clean     = trim( str_replace( [ '*', '✓' ], '', $opt ) );
				$options[] = [
					'text'    => $clean,
					'correct' => $reveal ? $is_correct : null,
				];
			}
			$out[] = [
				'index'    => $i,
				'text'     => $text,
				'options'  => $options,
				'_correct' => $correct,
			];
			++$i;
		}
		return $out;
	}

	public static function pass_score( int $course_id ): int {
		$s = (int) get_post_meta( $course_id, 'cb_pass_score', true );
		return $s > 0 ? $s : 60;
	}

	public static function cert_number( int $course_id, int $user_id ): string {
		return 'CB-' . strtoupper( substr( md5( $course_id . '-' . $user_id . '-' . wp_salt( 'auth' ) ), 0, 10 ) );
	}

	/**
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function get_course_quiz( int $course_id, int $user_id ) {
		return self::attempt( $course_id, $user_id, false, null );
	}

	public static function submit_course_quiz( int $course_id, int $user_id, array $answers ) {
		return self::attempt( $course_id, $user_id, false, $answers );
	}

	public static function get_lesson_quiz( int $lesson_id, int $user_id ) {
		return self::attempt( $lesson_id, $user_id, true, null );
	}

	public static function submit_lesson_quiz( int $lesson_id, int $user_id, array $answers ) {
		return self::attempt( $lesson_id, $user_id, true, $answers );
	}

	private static function attempt( int $id, int $user, bool $lesson, ?array $answers ) {
		global $wpdb;
		if ( $user <= 0 ) {
			return new \WP_Error( 'UNAUTHORIZED', 'وارد حساب شوید.', [ 'status' => 401 ] );
		}
		[ $course, $index ] = $lesson ? CourseCatalogService::decode_lesson( $id ) : [ $id, null ];
		if ( 'cb_course' !== get_post_type( $course ) || ( $lesson && ! isset( CourseCatalogService::parse_lessons( $course )[ $index ] ) ) ) {
			return new \WP_Error( 'NOT_FOUND', 'دوره یا درس پیدا نشد.', [ 'status' => 404 ] );
		}
		$lock = 'cb_quiz_' . md5( $wpdb->usermeta . ':' . $user );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 2)', $lock ) ) ) {
			return new \WP_Error( 'QUIZ_BUSY', 'دوباره تلاش کنید.', [ 'status' => 409 ] );
		}
		try {
			wp_cache_delete( $user, 'user_meta' );
			if ( ! CourseCatalogService::is_course_accessible( $course, $user ) ) {
				return new \WP_Error( 'ENROLLMENT_REQUIRED', 'ثبت‌نام لازم است.', [ 'status' => 403 ] );
			}
			return self::evaluate_attempt( $course, $index, $id, $user, $answers );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private static function evaluate_attempt( int $course, ?int $index, int $id, int $user, ?array $answers ) {
		$lesson = null !== $index;
		$stored = $lesson ? get_post_meta( $course, 'cb_lesson_quiz_' . $index, true ) : [];
		$raw    = $lesson ? ( $stored['questions'] ?? '' ) : get_post_meta( $course, 'cb_quiz', true );
		$pass   = $lesson ? (int) ( $stored['passScore'] ?? 60 ) : self::pass_score( $course );
		$items  = self::parse_quiz_lines( (string) $raw, true );
		$flag   = $lesson ? "cb_lquiz_passed_{$course}_{$index}" : "cb_quiz_passed_{$course}";
		$key    = 'cb_quiz_state_' . ( $lesson ? 'l_' : 'c_' ) . $id;
		$state  = get_user_meta( $user, $key, true );
		$state  = is_array( $state ) ? $state : [];
		$passed = (bool) get_user_meta( $user, $flag, true );
		$base   = [ ( $lesson ? 'lessonId' : 'courseId' ) => $id, 'passScore' => $pass ];
		$limit  = (int) get_post_meta( $course, 'cb_quiz_attemptLimit', true );
		$time   = (int) get_post_meta( $course, 'cb_quiz_timeLimitSeconds', true );
		$now    = time();
		$count  = $state['attempt'] ?? 0;
		$active = ! empty( $state['active'] );
		$end    = $state['expiresAt'] ?? 0;

		if ( null !== $answers && $passed ) {
			if ( empty( $state['result']['passed'] ) ) {
				return new \WP_Error( 'ALREADY_PASSED', 'این آزمون قبلاً قبول شده است.', [ 'status' => 409 ] );
			}
			return [ 'duplicateAttempt' => true ] + $state['result'];
		}
		if ( ! $items && null !== $answers ) {
			return new \WP_Error( 'NO_QUIZ', 'آزمون موجود نیست.', [ 'status' => 400 ] );
		}
		foreach ( $items as $q ) {
			if ( count( $q['options'] ) < 2 || 1 !== count( array_filter( array_column( $q['options'], 'correct' ) ) )
				|| in_array( '', array_column( $q['options'], 'text' ), true ) || $pass < 1 || $pass > 100 ) {
				return new \WP_Error( 'INVALID_QUIZ', 'ساختار آزمون معتبر نیست.', [ 'status' => 422 ] );
			}
		}

		$revision = hash( 'sha256', wp_json_encode( [ $raw, $pass, $limit, $time ] ) );
		if ( $active && ( ( $end && $now >= $end ) || $revision !== $state['revision'] ) ) {
			if ( null !== $answers ) {
				return new \WP_Error( 'QUIZ_EXPIRED', 'اعتبار این تلاش تمام شد.', [ 'status' => 409 ] );
			}
			$active = false;
		}
		if ( $items && ! $passed && ! $active ) {
			if ( $limit && $count >= $limit ) {
				return new \WP_Error( 'ATTEMPT_LIMIT', 'تعداد تلاش‌های مجاز تمام شد.', [ 'status' => 409 ] );
			}
			if ( null !== $answers && ( $time || $limit ) ) {
				return new \WP_Error( 'QUIZ_NOT_STARTED', 'ابتدا آزمون را باز کنید.', [ 'status' => 409 ] );
			}
			$order = array_keys( $items );
			if ( get_post_meta( $course, 'cb_quiz_shuffle', true ) ) {
				shuffle( $order );
			}
			$end = $time ? $now + $time : 0;
			$state = [
				'attempt' => ++$count, 'active' => true, 'expiresAt' => $end,
				'order' => $order, 'revision' => $revision,
			];
			if ( null === $answers && ! update_user_meta( $user, $key, $state ) ) {
				return new \WP_Error( 'QUIZ_BUSY', 'شروع آزمون ثبت نشد.', [ 'status' => 409 ] );
			}
		}
		if ( null === $answers ) {
			$public = [];
			foreach ( $passed || ! $items ? array_keys( $items ) : $state['order'] as $i ) {
				$q = $items[ $i ];
				$public[] = [
					'index'   => $q['index'],
					'text'    => $q['text'],
					'options' => array_map( static function ( $option ) {
						return [ 'text' => $option['text'] ];
					}, $q['options'] ),
				];
			}
			return $base + [
				'title' => $lesson ? ( $stored['title'] ?? 'آزمونِ این درس' ) : 'آزمونِ پایانِ دوره',
				'questions' => $public, 'alreadyPassed' => $passed, 'hasQuiz' => ! empty( $items ),
				'attempt' => $count, 'expiresAt' => $end, 'attemptLimit' => $limit,
			];
		}

		$correct = 0;
		foreach ( $answers as $i => $given ) {
			if ( ! is_int( $i ) || ! is_int( $given ) || ! isset( $items[ $i ]['options'][ $given ] ) ) {
				return new \WP_Error( 'INVALID_ANSWERS', 'پاسخ معتبر نیست.', [ 'status' => 400 ] );
			}
			if ( $items[ $i ]['_correct'] === $given ) {
				++$correct;
			}
		}
		$score = (int) round( 100 * $correct / count( $items ) );
		$passed = $score >= $pass;
		$result = $base + [ 'score' => $score, 'passed' => $passed, 'duplicateAttempt' => false ];
		if ( ! $lesson ) {
			$result['certificateNumber'] = $passed ? self::cert_number( $course, $user ) : null;
		}
		$state['active'] = false;
		$state['result'] = $result;
		if ( ! update_user_meta( $user, $key, $state ) ) {
			return new \WP_Error( 'QUIZ_BUSY', 'نتیجه ثبت نشد.', [ 'status' => 409 ] );
		}
		if ( $passed ) {
			update_user_meta( $user, $flag, 1 );
			if ( ! $lesson ) {
				self::issue_certificate( $course, $user );
			}
		}
		return $result;
	}

	/**
	 * Admin upsert for course quiz.
	 *
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function upsert_course_quiz( int $course_id, array $data ) {
		$course = get_post( $course_id );
		if ( ! $course || 'cb_course' !== $course->post_type ) {
			return new \WP_Error( 'NOT_FOUND', 'دوره یافت نشد', [ 'status' => 404 ] );
		}
		$bounds = [ 'attemptLimit' => 1000, 'timeLimitSeconds' => 604800 ];
		foreach ( $bounds as $name => $max ) {
			if ( isset( $data[ $name ] ) && ( ! is_int( $data[ $name ] ) || $data[ $name ] < 0 || $data[ $name ] > $max ) ) {
				return new \WP_Error( 'INVALID_POLICY', 'محدودیت معتبر نیست.', [ 'status' => 400 ] );
			}
		}
		if ( isset( $data['shuffle'] ) && ! is_bool( $data['shuffle'] ) ) {
			return new \WP_Error( 'INVALID_POLICY', 'تنظیم ترتیب معتبر نیست.', [ 'status' => 400 ] );
		}
		foreach ( [ 'attemptLimit', 'timeLimitSeconds', 'shuffle' ] as $name ) {
			if ( isset( $data[ $name ] ) ) {
				update_post_meta( $course_id, 'cb_quiz_' . $name, (int) $data[ $name ] );
			}
		}
		if ( isset( $data['questions'] ) ) {
			update_post_meta( $course_id, 'cb_quiz', sanitize_textarea_field( (string) $data['questions'] ) );
		}
		if ( isset( $data['passScore'] ) ) {
			update_post_meta( $course_id, 'cb_pass_score', max( 1, min( 100, (int) $data['passScore'] ) ) );
		}
		return [ 'ok' => true, 'courseId' => $course_id ];
	}

	/**
	 * Issues a certificate once per (course, user) and registers it in cb_cert_index.
	 */
	public static function issue_certificate( int $course_id, int $user_id ): string {
		$number = self::cert_number( $course_id, $user_id );
		$certs  = get_user_meta( $user_id, 'cb_certs', true );
		$certs  = is_array( $certs ) ? $certs : [];
		foreach ( $certs as $c ) {
			if ( ( $c['certNumber'] ?? '' ) === $number ) {
				return $number;
			}
		}

		$user  = get_userdata( $user_id );
		$entry = [
			'id'          => count( $certs ) + 1,
			'courseId'    => $course_id,
			'courseTitle' => get_the_title( $course_id ),
			'certNumber'  => $number,
			'issuedAt'    => gmdate( 'c' ),
			'userName'    => $user ? $user->display_name : '',
		];
		$certs[] = $entry;
		update_user_meta( $user_id, 'cb_certs', $certs );

		$index            = get_option( 'cb_cert_index', [] );
		$index            = is_array( $index ) ? $index : [];
		$index[ $number ] = [
			'courseTitle' => $entry['courseTitle'],
			'issuedAt'    => $entry['issuedAt'],
		];
		update_option( 'cb_cert_index', $index, false );

		return $number;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function list_certificates( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return [];
		}
		$certs = get_user_meta( $user_id, 'cb_certs', true );
		$certs = is_array( $certs ) ? $certs : [];
		$out   = [];
		foreach ( $certs as $c ) {
			$out[] = [
				'id'          => (int) ( $c['id'] ?? 0 ),
				'courseId'    => (int) ( $c['courseId'] ?? 0 ),
				'courseTitle' => (string) ( $c['courseTitle'] ?? '' ),
				'certNumber'  => (string) ( $c['certNumber'] ?? '' ),
				'issuedAt'    => (string) ( $c['issuedAt'] ?? gmdate( 'c' ) ),
				'userName'    => $c['userName'] ?? null,
			];
		}
		return $out;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function verify_certificate( string $number ): array {
		$index = get_option( 'cb_cert_index', [] );
		if ( is_array( $index ) && isset( $index[ $number ] ) ) {
			return [
				'valid'       => true,
				'courseTitle' => $index[ $number ]['courseTitle'] ?? null,
				'certNumber'  => $number,
				'issuedAt'    => $index[ $number ]['issuedAt'] ?? null,
			];
		}
		return [
			'valid'       => false,
			'courseTitle' => null,
			'certNumber'  => $number,
			'issuedAt'    => null,
		];
	}
}

}
