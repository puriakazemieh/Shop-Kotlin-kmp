<?php
namespace Carmilla\Core\Academy;

defined( 'ABSPATH' ) || exit;

/**
 * Explicit CLI migration for a quiescent, backed-up site. Originals stay authoritative.
 * The shadow projection stores references, never protected URLs or access grants.
 */
final class AcademySchema {
	private static function prefix(): string {
		global $wpdb;
		if ( 'cli' !== PHP_SAPI || ! current_user_can( 'manage_options' ) || is_multisite()
			|| ! preg_match( '/^[a-zA-Z0-9_]{1,40}$/D', $wpdb->prefix ) ) {
			throw new \RuntimeException( 'Single-site CLI administrator required.' );
		}
		return $wpdb->prefix . 'cb_lms_';
	}

	public static function install(): void {
		global $wpdb;
		$p = self::prefix();
		$types = [
			'course'     => 'course_id bigint unsigned NOT NULL, syllabus_hash char(64) NOT NULL, PRIMARY KEY (course_id)',
			'section'    => 'course_id bigint unsigned NOT NULL, section_no int unsigned NOT NULL, PRIMARY KEY (course_id,section_no)',
			'lesson'     => 'lesson_id bigint unsigned NOT NULL, course_id bigint unsigned NOT NULL, section_no int unsigned NOT NULL, position_no int unsigned NOT NULL, preview tinyint NOT NULL, PRIMARY KEY (lesson_id), UNIQUE KEY position_key (course_id,position_no)',
			'enrollment' => 'course_id bigint unsigned NOT NULL, student_id bigint unsigned NOT NULL, PRIMARY KEY (course_id,student_id), KEY student (student_id)',
			'progress'   => 'course_id bigint unsigned NOT NULL, student_id bigint unsigned NOT NULL, lesson_id bigint unsigned NOT NULL, PRIMARY KEY (course_id,student_id,lesson_id)',
		];
		foreach ( $types as $suffix => $columns ) {
			$table = $p . $suffix;
			$sql = "CREATE TABLE IF NOT EXISTS `$table` ($columns) ENGINE=InnoDB " . $wpdb->get_charset_collate();
			if ( false === $wpdb->query( $sql ) ) {
				throw new \RuntimeException( 'Schema installation failed.' );
			}
			$status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS WHERE Name = %s', $table ) );
			if ( ! $status || 'InnoDB' !== $status->Engine ) {
				throw new \RuntimeException( 'Transactional storage required.' );
			}
		}
	}

	/** Idempotent per-course refresh. Reject changed positional identifiers. */
	public static function import_course( int $id ): void {
		global $wpdb;
		$p = self::prefix();
		if ( $id < 1 || 'cb_course' !== get_post_type( $id ) || $id > intdiv( PHP_INT_MAX, CourseCatalogService::LESSON_BASE ) - 1 ) {
			throw new \InvalidArgumentException( 'Invalid course.' );
		}
		$lessons = CourseCatalogService::parse_lessons( $id );
		if ( count( $lessons ) >= CourseCatalogService::LESSON_BASE ) {
			throw new \RuntimeException( 'Lesson identifier overflow.' );
		}
		$digest = hash( 'sha256', wp_json_encode( $lessons, JSON_THROW_ON_ERROR ) );
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			throw new \RuntimeException( 'Transaction unavailable.' );
		}
		try {
			$old = $wpdb->get_var( $wpdb->prepare( "SELECT syllabus_hash FROM {$p}course WHERE course_id=%d FOR UPDATE", $id ) );
			if ( $wpdb->last_error || ( null !== $old && $old !== $digest ) ) {
				throw new \RuntimeException( 'Syllabus requires manual reconciliation.' );
			}
			$course = [ 'course_id' => $id ];
			if ( null === $old ) {
				self::insert( $p . 'course', $course + [ 'syllabus_hash' => $digest ] );
				$section = $course + [ 'section_no' => 1 ];
				self::insert( $p . 'section', $section );
				foreach ( $lessons as $index => $lesson ) {
					self::insert( $p . 'lesson', $section + [
						'lesson_id'   => CourseCatalogService::lesson_id( $id, $index ),
						'position_no' => $index,
						'preview'     => (int) $lesson['free'],
					] );
				}
			}
			foreach ( [ 'progress', 'enrollment' ] as $suffix ) {
				if ( false === $wpdb->delete( $p . $suffix, $course ) ) {
					throw new \RuntimeException( 'Refresh failed.' );
				}
			}
			$cursor = 0;
			do {
				$rows = $wpdb->get_results( $wpdb->prepare(
					"SELECT umeta_id,user_id FROM {$wpdb->usermeta} WHERE meta_key=%s AND umeta_id>%d ORDER BY umeta_id LIMIT 200",
					"cb_course_prog_$id", $cursor
				) );
				if ( $wpdb->last_error ) {
					throw new \RuntimeException( 'Progress read failed.' );
				}
				foreach ( $rows as $row ) {
					$cursor = (int) $row->umeta_id;
					$uid = (int) $row->user_id;
					$done = get_user_meta( $uid, "cb_course_prog_$id", true );
					if ( ! is_array( $done ) || ! get_userdata( $uid ) ) {
						throw new \RuntimeException( 'Invalid student record.' );
					}
					$student = $course + [ 'student_id' => $uid ];
					self::insert( $p . 'enrollment', $student );
					foreach ( $done as $index ) {
						if ( ! is_int( $index ) || ! isset( $lessons[ $index ] ) ) {
							throw new \RuntimeException( 'Unmapped lesson.' );
						}
						self::insert( $p . 'progress', $student + [ 'lesson_id' => CourseCatalogService::lesson_id( $id, $index ) ] );
					}
				}
			} while ( 200 === count( $rows ) );
			if ( false === $wpdb->query( 'COMMIT' ) ) {
				throw new \RuntimeException( 'Commit failed.' );
			}
		} catch ( \Throwable $error ) {
			$wpdb->query( 'ROLLBACK' );
			throw $error;
		}
	}

	private static function insert( string $table, array $values ): void {
		global $wpdb;
		if ( 1 !== $wpdb->insert( $table, $values ) ) {
			throw new \RuntimeException( 'Snapshot insert failed.' );
		}
	}
}
