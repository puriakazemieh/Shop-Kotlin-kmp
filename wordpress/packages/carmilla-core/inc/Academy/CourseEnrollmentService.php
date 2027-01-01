<?php
namespace Carmilla\Core\Academy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\CourseEnrollmentService', false ) ) {

require_once __DIR__ . '/AcademyNotices.php';

/**
 * Canonical Shared Course Enrollment & Progress Service.
 *
 * Uses cb_course_prog_{$course_id} user meta so Theme-only, Plugin-only,
 * and Co-install modes share identical enrollment state and progress percentages.
 * Paid courses fail closed unless purchased or explicitly granted.
 *
 * Part of Task P04-WORDPRESS-CODE-027A.
 */
class CourseEnrollmentService {

	public static function is_enrolled( int $course_id, int $user_id ): bool {
		return CourseCatalogService::is_course_accessible( $course_id, $user_id );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function my_courses( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return [];
		}
		$posts = get_posts( [
			'post_type'   => 'cb_course',
			'post_status' => 'publish',
			'numberposts' => 100,
		] );
		$out = [];
		foreach ( $posts as $c ) {
			if ( $c instanceof \WP_Post && self::is_enrolled( (int) $c->ID, $user_id ) ) {
				$out[] = CourseCatalogService::summary_dto( $c, $user_id );
			}
		}
		return $out;
	}

	/**
	 * Enrolls a user in a free course, or verifies access for a paid course.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function enroll( int $course_id, int $user_id ) {
		if ( $user_id <= 0 ) {
			return new \WP_Error( 'UNAUTHORIZED', 'لطفاً وارد حساب کاربری خود شوید.', [ 'status' => 401 ] );
		}

		$course = get_post( $course_id );
		if ( ! $course || 'cb_course' !== $course->post_type || 'publish' !== $course->post_status ) {
			return new \WP_Error( 'NOT_FOUND', 'دوره یافت نشد', [ 'status' => 404 ] );
		}

		$slug = (string) get_post_meta( $course_id, 'cb_product_slug', true );
		$policy = get_user_meta( $user_id, "cb_course_policy_{$course_id}", true );
		$paid = '' !== $slug || (float) get_post_meta( $course_id, 'cb_price', true ) > 0;
		if ( ! CourseCatalogService::is_enabled() || ( ( $paid || '' !== $policy ) && ! self::is_enrolled( $course_id, $user_id ) ) ) {
			return new \WP_Error( 'ENROLLMENT_REQUIRED', 'برای ثبت‌نام در این دوره ابتدا باید آن را تهیه کنید.', [ 'status' => 403 ] );
		}

		$done = get_user_meta( $user_id, "cb_course_prog_{$course_id}", true );
		if ( ! is_array( $done ) ) {
			if ( ! update_user_meta( $user_id, "cb_course_prog_{$course_id}", [] ) ) {
				return new \WP_Error( 'ENROLLMENT_FAILED', 'ثبت‌نام ذخیره نشد.', [ 'status' => 503 ] );
			}
			AcademyNotices::registered( $user_id, $course_id );
		}

		return CourseCatalogService::detail_dto( $course, $user_id );
	}

	/**
	 * Updates lesson completion progress in cb_course_prog_{$course_id}.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function update_lesson_progress( int $lesson_id, int $user_id, ?bool $completed, ?int $position = null ) {
		if ( $user_id <= 0 ) {
			return new \WP_Error( 'UNAUTHORIZED', 'لطفاً وارد حساب کاربری خود شوید.', [ 'status' => 401 ] );
		}

		[ $course_id, $index ] = CourseCatalogService::decode_lesson( $lesson_id );
		$course                = get_post( $course_id );
		if ( ! $course || 'cb_course' !== $course->post_type ) {
			return new \WP_Error( 'NOT_FOUND', 'درس یافت نشد', [ 'status' => 404 ] );
		}

		$lessons = CourseCatalogService::parse_lessons( $course_id );
		if ( $index < 0 || $index >= count( $lessons ) ) {
			return new \WP_Error( 'NOT_FOUND', 'درس یافت نشد', [ 'status' => 404 ] );
		}

		if ( ! self::is_enrolled( $course_id, $user_id ) ) {
			return new \WP_Error( 'ENROLLMENT_REQUIRED', 'دسترسی به پیشرفت این درس نیازمند ثبت‌نام در دوره است.', [ 'status' => 403 ] );
		}

		if ( null !== $position && ( $position < 0 || $position > 604800 ) ) {
			return new \WP_Error( 'INVALID_POSITION', 'زمان درس معتبر نیست.', [ 'status' => 400 ] );
		}
		// Completions share one array across lessons. Serialize the entire course
		// and discard the request-local snapshot read during authorization.
		global $wpdb;
		$lock = 'cb_progress_' . md5( $wpdb->usermeta . ':' . $user_id . ':' . $course_id );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 2)', $lock ) ) ) {
			return new \WP_Error( 'PROGRESS_CONFLICT', 'ذخیره پیشرفت را دوباره امتحان کنید.', [ 'status' => 409 ] );
		}
		try {
			wp_cache_delete( $user_id, 'user_meta' );
			if ( ! self::is_enrolled( $course_id, $user_id ) ) {
				return new \WP_Error( 'ENROLLMENT_REQUIRED', 'ثبت‌نام معتبر نیست.', [ 'status' => 403 ] );
			}
			return self::merge_progress( $course_id, $lesson_id, $user_id, $index, count( $lessons ), $completed, $position );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private static function merge_progress( int $course_id, int $lesson_id, int $user_id, int $index, int $total, ?bool $completed, ?int $position ) {
		$key = "cb_course_prog_{$course_id}";
		$position_key = "cb_lesson_position_{$lesson_id}";
		// A late heartbeat must not clear completion or rewind another device.
		$done = get_user_meta( $user_id, $key, true );
		$done = is_array( $done ) ? array_map( 'intval', $done ) : [];
		// Unversioned false is an observation, never an explicit reset.
		if ( true === $completed && ! in_array( $index, $done, true ) ) {
			$done[] = $index;
			update_user_meta( $user_id, $key, array_values( $done ) );
			if ( array_values( $done ) !== get_user_meta( $user_id, $key, true ) ) {
				return new \WP_Error( 'PROGRESS_CONFLICT', 'وضعیت درس تغییر کرد.', [ 'status' => 409 ] );
			}
			if ( count( $done ) === $total ) {
				AcademyNotices::queue( $user_id, $course_id, 'completed' );
			}
		}
		if ( in_array( $index, $done, true ) ) {
			delete_user_meta( $user_id, $position_key );
		} elseif ( null !== $position ) {
			$before = get_user_meta( $user_id, $position_key, true );
			if ( $position > (int) $before && ! update_user_meta( $user_id, $position_key, $position, $before ) ) {
				if ( $position > (int) get_user_meta( $user_id, $position_key, true ) ) {
					return new \WP_Error( 'POSITION_CONFLICT', 'ذخیره زمان را دوباره امتحان کنید.', [ 'status' => 409 ] );
				}
			}
		}

		return [
			'courseId'         => $course_id,
			'totalLessons'     => $total,
			'completedLessons' => count( $done ),
			'progressPercent'  => $total > 0 ? (int) round( count( $done ) / $total * 100 ) : 0,
		];
	}
}

}
