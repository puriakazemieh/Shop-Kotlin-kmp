<?php
namespace Carmilla\Core\Academy;

defined( 'ABSPATH' ) || exit;

/** Offline, site-local quiz archive. No enrollment or certificate issuance. */
final class AcademyQuizSchema {
	private static function prefix(): string {
		global $wpdb;
		if ( PHP_SAPI !== 'cli' || is_multisite() || ! current_user_can( 'manage_options' )
			|| ! preg_match( '/^[a-zA-Z0-9_]{1,40}$/D', $wpdb->prefix ) ) {
			throw new \RuntimeException( 'Single-site CLI administrator required.' );
		}
		return $wpdb->prefix . 'cb_lms_';
	}

	public static function install(): void {
		global $wpdb;
		$p = self::prefix();
		$tables = [
			$p . 'quiz' => $wpdb->prepare(
				'CREATE TABLE IF NOT EXISTS %i (revision char(64) NOT NULL, course_id bigint unsigned NOT NULL, lesson_no int NOT NULL, threshold tinyint unsigned NOT NULL, question_count int unsigned NOT NULL, PRIMARY KEY (revision), KEY course (course_id,lesson_no)) ENGINE=InnoDB',
				$p . 'quiz'
			),
			$p . 'question' => $wpdb->prepare(
				'CREATE TABLE IF NOT EXISTS %i (revision char(64) NOT NULL, ordinal int unsigned NOT NULL, body longtext NOT NULL, PRIMARY KEY (revision,ordinal)) ENGINE=InnoDB',
				$p . 'question'
			),
			$p . 'attempt' => $wpdb->prepare(
				'CREATE TABLE IF NOT EXISTS %i (request_id char(36) NOT NULL, student_id bigint unsigned NOT NULL, revision char(64) NOT NULL, answers longtext NOT NULL, score tinyint unsigned NOT NULL, PRIMARY KEY (request_id), KEY history (student_id,revision)) ENGINE=InnoDB',
				$p . 'attempt'
			),
			$p . 'certificate' => $wpdb->prepare(
				'CREATE TABLE IF NOT EXISTS %i (course_id bigint unsigned NOT NULL, student_id bigint unsigned NOT NULL, number_hash char(64) NOT NULL, issued_at varchar(40) NOT NULL, PRIMARY KEY (course_id,student_id), UNIQUE KEY number_key (number_hash)) ENGINE=InnoDB',
				$p . 'certificate'
			),
		];
		foreach ( $tables as $table => $create ) {
			if ( false === $wpdb->query( $create . ' ' . $wpdb->get_charset_collate() ) ) {
				throw new \RuntimeException( 'Quiz archive installation failed.' );
			}
			$status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS WHERE Name = %s', $table ) );
			if ( ! $status || 'InnoDB' !== $status->Engine ) {
				throw new \RuntimeException( 'InnoDB required.' );
			}
		}
	}

	public static function snapshot( int $course, int $lesson = -1 ): string {
		global $wpdb;
		$p = self::prefix();
		if ( $course < 1 || 'cb_course' !== get_post_type( $course ) || $lesson < -1 ) {
			throw new \InvalidArgumentException( 'Unknown quiz.' );
		}
		if ( -1 === $lesson ) {
			$raw = get_post_meta( $course, 'cb_quiz', true );
			$pass = CourseQuizService::pass_score( $course );
		} else {
			if ( ! isset( CourseCatalogService::parse_lessons( $course )[ $lesson ] ) ) {
				throw new \InvalidArgumentException( 'Unknown lesson.' );
			}
			$stored = get_post_meta( $course, 'cb_lesson_quiz_' . $lesson, true );
			$raw = $stored['questions'] ?? '';
			$pass = (int) ( $stored['passScore'] ?? 60 );
		}
		$questions = CourseQuizService::parse_quiz_lines( (string) $raw, true );
		if ( ! $questions || count( $questions ) !== count( preg_split( '/\R/u', trim( $raw ), -1, PREG_SPLIT_NO_EMPTY ) )
			|| $pass < 1 || $pass > 100 ) {
			throw new \InvalidArgumentException( 'Invalid quiz.' );
		}
		foreach ( $questions as $question ) {
			$options = $question['options'];
			if ( count( $options ) < 2 || in_array( '', array_column( $options, 'text' ), true )
				|| 1 !== count( array_filter( array_column( $options, 'correct' ) ) ) ) {
				throw new \InvalidArgumentException( 'Ambiguous answer key.' );
			}
		}
		$revision = self::digest( $course, $lesson, $pass, $questions );
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			throw new \RuntimeException( 'Transaction unavailable.' );
		}
		try {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT revision FROM {$p}quiz WHERE revision=%s FOR UPDATE", $revision ) );
			if ( $wpdb->last_error ) {
				throw new \RuntimeException( 'Quiz read failed.' );
			}
			if ( null === $exists ) {
				self::write( $p . 'quiz', [
					'revision' => $revision, 'course_id' => $course, 'lesson_no' => $lesson,
					'threshold' => $pass, 'question_count' => count( $questions ),
				] );
				foreach ( $questions as $index => $question ) {
					self::write( $p . 'question', [
						'revision' => $revision, 'ordinal' => $index, 'body' => json_encode( $question, JSON_THROW_ON_ERROR ),
					] );
				}
			}
			if ( false === $wpdb->query( 'COMMIT' ) ) {
				throw new \RuntimeException( 'Commit failed.' );
			}
		} catch ( \Throwable $error ) {
			$wpdb->query( 'ROLLBACK' );
			throw $error;
		}
		return $revision;
	}

	private static function digest( int $course, int $lesson, int $pass, array $questions ): string {
		return hash( 'sha256', json_encode( [ 'v1', $course, $lesson, $pass, $questions ], JSON_THROW_ON_ERROR ) );
	}

	private static function grade( string $revision, array $answers ): array {
		global $wpdb;
		$p = self::prefix();
		$quiz = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}quiz WHERE revision=%s", $revision ) );
		$bodies = $wpdb->get_col( $wpdb->prepare( "SELECT body FROM {$p}question WHERE revision=%s ORDER BY ordinal", $revision ) );
		$questions = array_map( static function ( $body ) {
			return json_decode( $body, true, 512, JSON_THROW_ON_ERROR );
		}, $bodies );
		if ( ! $quiz || ! $questions || (int) $quiz->question_count !== count( $questions )
			|| $revision !== self::digest( (int) $quiz->course_id, (int) $quiz->lesson_no, (int) $quiz->threshold, $questions ) ) {
			throw new \RuntimeException( 'Incomplete or invalid revision.' );
		}
		$correct = 0;
		foreach ( $answers as $i => $answer ) {
			if ( ! is_int( $answer ) || ! isset( $questions[ $i ]['options'][ $answer ] ) ) {
				throw new \InvalidArgumentException( 'Unknown choice.' );
			}
			$correct += (int) ( $answer === $questions[ $i ]['_correct'] );
		}
		$score = (int) round( 100 * $correct / count( $questions ) );
		return [ 'score' => $score, 'passed' => $score >= (int) $quiz->threshold ];
	}

	/** Only import actual responses. A legacy pass flag does not imply a score. */
	public static function record( string $request, int $student, string $revision, array $answers ): array {
		global $wpdb;
		$p = self::prefix();
		if ( ! wp_is_uuid( $request, 4 ) || $student < 1 || ! get_userdata( $student ) ) {
			throw new \InvalidArgumentException( 'Invalid attempt identity.' );
		}
		$result = self::grade( $revision, $answers );
		ksort( $answers );
		$encoded = json_encode( $answers, JSON_THROW_ON_ERROR );
		$old = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}attempt WHERE request_id=%s", $request ) );
		if ( $old ) {
			if ( (int) $old->student_id !== $student || $old->revision !== $revision || $old->answers !== $encoded
				|| (int) $old->score !== $result['score'] ) {
				throw new \RuntimeException( 'Attempt conflict.' );
			}
			return $result;
		}
		self::write( $p . 'attempt', [
			'request_id' => $request, 'student_id' => $student, 'revision' => $revision,
			'answers' => $encoded, 'score' => $result['score'],
		] );
		return $result;
	}

	public static function replay( string $request ): array {
		global $wpdb;
		$p = self::prefix();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}attempt WHERE request_id=%s", $request ) );
		if ( ! $row ) {
			throw new \InvalidArgumentException( 'Missing attempt.' );
		}
		$result = self::grade( $row->revision, json_decode( $row->answers, true, 512, JSON_THROW_ON_ERROR ) );
		if ( (int) $row->score !== $result['score'] ) {
			throw new \RuntimeException( 'Score mismatch.' );
		}
		return $result;
	}

	public static function certificates( int $student ): void {
		global $wpdb;
		$p = self::prefix();
		$certs = get_user_meta( $student, 'cb_certs', true );
		if ( $student < 1 || ! get_userdata( $student ) || ! is_array( $certs ) ) {
			throw new \InvalidArgumentException( 'No certificate list.' );
		}
		foreach ( $certs as $cert ) {
			$course = (int) ( $cert['courseId'] ?? 0 );
			if ( $course < 1 || 'cb_course' !== get_post_type( $course ) || empty( $cert['certNumber'] )
				|| empty( $cert['issuedAt'] ) || ! \DateTimeImmutable::createFromFormat( DATE_ATOM, $cert['issuedAt'] ) ) {
				throw new \InvalidArgumentException( 'Invalid certificate.' );
			}
			$hash = hash( 'sha256', $cert['certNumber'] );
			$old = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}certificate WHERE course_id=%d AND student_id=%d", $course, $student ) );
			if ( $old ) {
				if ( $old->number_hash !== $hash || $old->issued_at !== $cert['issuedAt'] ) {
					throw new \RuntimeException( 'Certificate conflict.' );
				}
				continue;
			}
			self::write( $p . 'certificate', [
				'course_id' => $course, 'student_id' => $student, 'number_hash' => $hash, 'issued_at' => $cert['issuedAt'],
			] );
		}
	}

	private static function write( string $table, array $row ): void {
		global $wpdb;
		if ( 1 !== $wpdb->insert( $table, $row ) ) {
			throw new \RuntimeException( 'Archive insert failed.' );
		}
	}
}
