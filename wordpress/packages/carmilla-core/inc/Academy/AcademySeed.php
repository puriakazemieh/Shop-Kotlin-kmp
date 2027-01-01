<?php
namespace Carmilla\Core\Academy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Draft-only projection of the six academy-fa-v1 chunks. Never creates user grants. */
final class AcademySeed {
	private const JOURNAL = 'carmilla_academy_seed_v1';

	private static function project( array $chunks ): array {
		$groups = [];
		$keys = [];
		foreach ( $chunks as $chunk ) {
			if ( ! is_array( $chunk['data'] ?? null ) || isset( $groups[ $chunk['schema'] ] )
				|| [ 'academy.core' ] !== ( $chunk['dependencies'] ?? [] ) ) {
				return [];
			}
			$groups[ $chunk['schema'] ] = $chunk['data'];
			foreach ( $chunk['data'] as $row ) {
				$key = $row['seed_id'] ?? '';
				if ( ! preg_match( '/^[a-z0-9-]+$/D', $key ) || isset( $keys[ $key ] ) ) {
					return [];
				}
				$keys[ $key ] = true;
			}
		}
		foreach ( [ 'courses', 'lessons', 'sections', 'quizzes', 'certificates', 'entitlements' ] as $name ) {
			if ( empty( $groups[ 'academy_' . $name ] ) ) {
				return [];
			}
		}
		if ( count( $groups ) !== 6 ) {
			return [];
		}
		$plans = [];
		foreach ( $groups['academy_courses'] as $row ) {
			$key = $row['seed_id'];
			if ( empty( $row['title'] ) || ! is_numeric( $row['price'] ) || $row['price'] < 0
				|| (bool) $row['is_free'] !== ( 0.0 === (float) $row['price'] ) ) {
				return [];
			}
			$plans[ $key ] = [
				'post_title' => sanitize_text_field( $row['title'] ),
				'post_content' => sanitize_textarea_field( $row['description'] ),
				'meta_input' => [
					'_carmilla_academy_seed' => $key,
					'cb_price' => (float) $row['price'],
					'cb_instructor' => sanitize_text_field( $row['instructor'] ),
					'cb_duration' => (int) $row['duration_hours'] * 60,
					'cb_level' => sanitize_text_field( $row['level'] ),
					'cb_requires_project' => (int) ! empty( $row['assignment'] ),
					'cb_project_description' => sanitize_text_field( $row['assignment'] ?? '' ),
				],
			];
		}
		$sections = [];
		foreach ( $groups['academy_sections'] as $row ) {
			if ( ! isset( $plans[ $row['course_id'] ] ) ) {
				return [];
			}
			$sections[ $row['seed_id'] ] = $row['course_id'];
			$plans[ $row['course_id'] ]['meta_input']['cb_seed_sections'][] = $row;
		}
		$lines = [];
		foreach ( $groups['academy_lessons'] as $row ) {
			$key = $sections[ $row['section_id'] ] ?? '';
			if ( ! $key || empty( $row['title'] ) || false !== strpos( $row['title'], '|' ) || ! empty( $row['video_url'] ) ) {
				return [];
			}
			$last[ $row['section_id'] ] = count( $lines[ $key ] ?? [] );
			$lines[ $key ][] = sanitize_text_field( $row['title'] ) . '||' . ( $row['is_preview'] ? 'free' : 'paid' );
			$plans[ $key ]['meta_input']['cb_seed_lessons'][] = $row;
		}
		foreach ( $lines as $key => $items ) {
			$plans[ $key ]['meta_input']['cb_lessons'] = implode( "\n", $items );
		}
		foreach ( $groups['academy_quizzes'] as $row ) {
			$key = $sections[ $row['section_id'] ] ?? '';
			$text = sanitize_textarea_field( $row['questions'] ?? '' );
			$parsed = CourseQuizService::parse_quiz_lines( $text, true );
			if ( ! $key || ! $parsed || count( $parsed ) !== $row['questions_count'] ) {
				return [];
			}
			foreach ( $parsed as $q ) {
				if ( count( $q['options'] ) < 2 || count( array_filter( array_column( $q['options'], 'correct' ) ) ) !== 1 ) {
					return [];
				}
			}
			$meta = &$plans[ $key ]['meta_input'];
			if ( isset( $meta['cb_quiz'] ) ) {
				$meta[ 'cb_lesson_quiz_' . $previous[ $key ] ] = [
					'questions' => $meta['cb_quiz'], 'passScore' => $meta['cb_pass_score'],
				];
			}
			$previous[ $key ] = $last[ $row['section_id'] ] ?? 0;
			$meta['cb_quiz'] = $text;
			$meta['cb_pass_score'] = (int) $row['passing_score'];
			$meta['cb_quiz_timeLimitSeconds'] = (int) $row['time_limit_minutes'] * 60;
			unset( $meta );
		}
		foreach ( [ 'academy_certificates', 'academy_entitlements' ] as $group ) {
			foreach ( $groups[ $group ] as $row ) {
				if ( ! isset( $plans[ $row['course_id'] ] ) ) {
					return [];
				}
				// Store only the fixture key. No user or issued serial is seeded.
				$plans[ $row['course_id'] ]['meta_input'][ 'cb_seed_' . $group ] =
					'academy_certificates' === $group ? sanitize_text_field( $row['template_name'] ) : $row['seed_id'];
			}
		}
		return $plans;
	}

	private static function fingerprint( int $id ): string {
		$post = get_post( $id );
		if ( ! $post || 'cb_course' !== $post->post_type || 'draft' !== $post->post_status ) {
			return '';
		}
		$meta = get_post_meta( $id );
		ksort( $meta );
		return hash( 'sha256', wp_json_encode( [ $post->to_array(), $meta ] ) );
	}

	public static function run( array $chunks, bool $dry, bool $rollback ) {
		if ( ! current_user_can( 'manage_options' ) || ! CourseCatalogService::is_enabled() ) {
			return new \WP_Error( 'seed_access', 'دسترسی ندارید.' );
		}
		$plans = self::project( $chunks );
		if ( ! $plans ) {
			return new \WP_Error( 'seed_invalid', 'بسته آموزشی معتبر نیست.' );
		}
		$lock = self::JOURNAL . '_lock';
		if ( ! $dry && ! add_option( $lock, time(), '', false ) ) {
			return new \WP_Error( 'import_locked', 'ورود در حال اجراست.' );
		}
		try {
			$journal = get_option( self::JOURNAL, [] );
			$counts = $rollback ? [ 'deleted' => 0, 'skipped_modified' => 0 ]
				: [ 'create' => 0, 'update' => 0, 'skip' => 0, 'conflict' => 0 ];
			$outcome = 'skip';
			foreach ( $plans as $key => $plan ) {
				$entry = $journal[ $key ] ?? null;
				$id = (int) ( $entry['id'] ?? 0 );
				if ( $id && ( $key !== get_post_meta( $id, '_carmilla_academy_seed', true )
					|| $entry['fingerprint'] !== self::fingerprint( $id ) ) ) {
					if ( ! $rollback ) {
						$counts['conflict'] = 1;
						return $counts;
					}
					++$counts['skipped_modified'];
					continue;
				}
				if ( $rollback ) {
					if ( $id && wp_delete_post( $id, true ) ) {
						unset( $journal[ $key ] );
						update_option( self::JOURNAL, $journal, false );
						++$counts['deleted'];
					}
					continue;
				}
				$digest = hash( 'sha256', wp_json_encode( $plan ) );
				if ( $id && $entry['digest'] === $digest ) {
					continue;
				}
				$outcome = $id ? 'update' : 'create';
				if ( $dry ) {
					continue;
				}
				$plan['post_type'] = 'cb_course';
				$plan['post_status'] = 'draft';
				if ( $id ) {
					$plan['ID'] = $id;
				}
				$id = $id ? wp_update_post( wp_slash( $plan ), true ) : wp_insert_post( wp_slash( $plan ), true );
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				$journal[ $key ] = [ 'id' => $id, 'fingerprint' => self::fingerprint( $id ), 'digest' => $digest ];
				if ( ! update_option( self::JOURNAL, $journal, false ) ) {
					return new \WP_Error( 'seed_journal', 'ثبت وضعیت انجام نشد.' );
				}
				do_action( 'carmilla_academy_seed_saved', $key );
			}
			if ( ! $rollback ) {
				$counts[ $outcome ] = count( $chunks );
			}
			return $counts;
		} finally {
			if ( ! $dry ) {
				delete_option( $lock );
			}
		}
	}
}
