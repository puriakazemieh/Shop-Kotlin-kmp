<?php
namespace Carmilla\Core\Builder;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\BuilderJobService', false ) ) {

require_once __DIR__ . '/BuilderPreview.php';

/**
 * Shared App Builder Job Lifecycle & Mock Runner Contract Service.
 *
 * Implements submit, status, retry, cancel, mock completion, and artifact
 * metadata/download checks on top of BuilderPairingService. Enforces target
 * entitlement before enqueue, cross-panel idempotency, cross-site isolation,
 * and artifact link expiry. Never invokes shell commands or stores signing keys.
 *
 * Part of Task P04-WORDPRESS-CODE-033A.
 */
class BuilderJobService {

	public const OPT_JOBS             = 'carmilla_builder_jobs';
	public const ARTIFACT_TTL_SECONDS = 900;
	public const ALLOWED_TARGETS      = [ 'android', 'ios', 'pwa', 'desktop' ];

	/**
	 * Submits a new build job (or returns the existing job for an active idempotency key).
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function submit_job( array $params ) {
		$identity = BuilderPairingService::get_site_identity();
		$site_id  = (string) $identity['siteId'];

		$site_check = self::assert_site_scope( $site_id, $params['siteId'] ?? null );
		if ( is_wp_error( $site_check ) ) {
			return $site_check;
		}

		$pairing = get_option( BuilderPairingService::OPT_PAIRING_STATE, null );
		if ( ! is_array( $pairing ) || 'PAIRED' !== ( $pairing['status'] ?? '' ) ) {
			return new \WP_Error( 'BUILDER_NOT_PAIRED', 'سایت هنوز با runner جفت (pair) نشده است.', [ 'status' => 409 ] );
		}

		$target = strtolower( trim( (string) ( $params['target'] ?? '' ) ) );
		if ( ! in_array( $target, self::ALLOWED_TARGETS, true ) ) {
			return new \WP_Error( 'INVALID_BUILDER_TARGET', 'هدف ساخت نامعتبر است.', [ 'status' => 400 ] );
		}

		if ( ! BuilderPairingService::is_builder_target_allowed( $target ) ) {
			return new \WP_Error( 'BUILDER_TARGET_NOT_ENTITLED', 'این هدف ساخت خریداری یا فعال نشده است.', [ 'status' => 403 ] );
		}

		$spec = BuilderPreview::resolve( $target, $params );
		if ( is_wp_error( $spec ) ) {
			return $spec;
		}

		$idempotency_key = trim( (string) ( $params['idempotencyKey'] ?? '' ) );
		if ( '' === $idempotency_key ) {
			$idempotency_key = 'job_' . bin2hex( random_bytes( 12 ) );
		}

		$jobs = self::load_jobs();
		foreach ( $jobs as $existing ) {
			if (
				( $existing['siteId'] ?? '' ) === $site_id
				&& ( $existing['target'] ?? '' ) === $target
				&& ( $existing['idempotencyKey'] ?? '' ) === $idempotency_key
				&& 'CANCELLED' !== ( $existing['status'] ?? '' )
			) {
				if ( isset( $existing['preview'] ) && $existing['preview'] !== $spec ) {
					return new \WP_Error( 'BUILDER_KEY_CONFLICT', 'مشخصات درخواست قبلی متفاوت است.', [ 'status' => 409 ] );
				}
				$existing['idempotentReplay'] = true;
				return $existing;
			}
		}

		$now    = time();
		$job_id = self::generate_job_id();
		$job    = [
			'contractVersion'  => BuilderPairingService::CONTRACT_VERSION,
			'jobId'            => $job_id,
			'siteId'           => $site_id,
			'hostMode'         => $identity['hostMode'],
			'target'           => $target,
			'preview'          => $spec,
			'status'           => 'QUEUED',
			'attempt'          => 1,
			'idempotencyKey'   => $idempotency_key,
			'idempotentReplay' => false,
			'sourcePanel'      => sanitize_text_field( (string) ( $params['sourcePanel'] ?? 'unknown' ) ),
			'runnerOrigin'     => (string) ( $pairing['origin'] ?? 'fake://runner.local' ),
			'isMock'           => true,
			'executionMode'    => 'MOCK_RUNNER',
			'commercialReady'  => false,
			'warning'          => 'خروجی آزمایشی (Mock) است و آماده انتشار تجاری نیست.',
			'createdAt'        => $now,
			'updatedAt'        => $now,
			'artifact'         => null,
		];

		$jobs[ $job_id ] = $job;
		self::save_jobs( $jobs );

		return $job;
	}

	/**
	 * Lists all jobs for the current site.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function list_jobs( ?string $requested_site_id = null ) {
		$site_id    = (string) BuilderPairingService::get_site_identity()['siteId'];
		$site_check = self::assert_site_scope( $site_id, $requested_site_id );
		if ( is_wp_error( $site_check ) ) {
			return $site_check;
		}

		$jobs = self::load_jobs();
		$out  = [];
		foreach ( $jobs as $job ) {
			if ( ( $job['siteId'] ?? '' ) === $site_id ) {
				$out[] = $job;
			}
		}
		return array_values( $out );
	}

	/**
	 * Returns status for a single job.
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function get_job_status( string $job_id, array $params = [] ) {
		return self::find_scoped_job( $job_id, $params['siteId'] ?? null );
	}

	/**
	 * Retries a FAILED or CANCELLED job after re-checking target entitlement.
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function retry_job( string $job_id, array $params = [] ) {
		$job = self::find_scoped_job( $job_id, $params['siteId'] ?? null );
		if ( is_wp_error( $job ) ) {
			return $job;
		}

		if ( ! BuilderPairingService::is_builder_target_allowed( (string) $job['target'] ) ) {
			return new \WP_Error( 'BUILDER_TARGET_NOT_ENTITLED', 'این هدف ساخت دیگر مجاز یا فعال نیست.', [ 'status' => 403 ] );
		}

		if ( ! in_array( (string) $job['status'], [ 'FAILED', 'CANCELLED' ], true ) ) {
			return new \WP_Error( 'JOB_RETRY_NOT_ALLOWED', 'فقط jobهای ناموفق یا لغوشده قابل تلاش مجدد هستند.', [ 'status' => 409 ] );
		}

		$jobs                      = self::load_jobs();
		$job['status']             = 'QUEUED';
		$job['attempt']            = (int) $job['attempt'] + 1;
		$job['artifact']           = null;
		$job['idempotentReplay']   = false;
		$job['updatedAt']          = time();
		$jobs[ $job['jobId'] ]     = $job;
		self::save_jobs( $jobs );

		return $job;
	}

	/**
	 * Cancels a QUEUED or RUNNING job.
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function cancel_job( string $job_id, array $params = [] ) {
		$job = self::find_scoped_job( $job_id, $params['siteId'] ?? null );
		if ( is_wp_error( $job ) ) {
			return $job;
		}

		if ( 'SUCCEEDED' === (string) $job['status'] ) {
			return new \WP_Error( 'JOB_ALREADY_COMPLETED', 'امکان لغو job تکمیل‌شده وجود ندارد.', [ 'status' => 409 ] );
		}

		if ( 'CANCELLED' === (string) $job['status'] ) {
			return $job;
		}

		$jobs                  = self::load_jobs();
		$job['status']         = 'CANCELLED';
		$job['updatedAt']      = time();
		$jobs[ $job['jobId'] ] = $job;
		self::save_jobs( $jobs );

		return $job;
	}

	/**
	 * Simulates mock runner completion (SUCCEEDED or FAILED) with mock artifact metadata.
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function mock_complete_job( string $job_id, array $params = [] ) {
		$job = self::find_scoped_job( $job_id, $params['siteId'] ?? null );
		if ( is_wp_error( $job ) ) {
			return $job;
		}

		if ( 'CANCELLED' === (string) $job['status'] ) {
			return new \WP_Error( 'JOB_CANCELLED', 'امکان تکمیل job لغوشده وجود ندارد.', [ 'status' => 409 ] );
		}

		$outcome = strtoupper( trim( (string) ( $params['outcome'] ?? 'SUCCEEDED' ) ) );
		if ( ! in_array( $outcome, [ 'SUCCEEDED', 'FAILED' ], true ) ) {
			return new \WP_Error( 'INVALID_MOCK_OUTCOME', 'وضعیت آزمایشی نامعتبر است.', [ 'status' => 400 ] );
		}

		$now               = time();
		$job['status']     = $outcome;
		$job['updatedAt']  = $now;

		if ( 'SUCCEEDED' === $outcome ) {
			$ttl_override = isset( $params['ttlSeconds'] ) ? (int) $params['ttlSeconds'] : self::ARTIFACT_TTL_SECONDS;
			$expires_at   = $now + $ttl_override;
			$target       = (string) $job['target'];
			$file_name    = 'carmilla-mock-' . $target . '-attempt-' . (int) $job['attempt'] . '.mock.json';
			$payload      = wp_json_encode( [
				'jobId'           => $job['jobId'],
				'siteId'          => $job['siteId'],
				'target'          => $target,
				'isMock'          => true,
				'commercialReady' => false,
				'note'            => 'Mock runner output only — not a signed commercial build.',
			] );

			$job['artifact'] = [
				'artifactId'      => 'art_' . bin2hex( random_bytes( 8 ) ),
				'fileName'        => $file_name,
				'mimeType'        => 'application/json',
				'sizeBytes'       => strlen( (string) $payload ),
				'sha256'          => hash( 'sha256', (string) $payload ),
				'isMock'          => true,
				'commercialReady' => false,
				'expiresAt'       => $expires_at,
				'downloadPath'    => '/' . RestInfrastructure::NAMESPACE . '/api/builder/jobs/' . $job['jobId'] . '/artifact',
			];
		}

		$jobs                  = self::load_jobs();
		$jobs[ $job['jobId'] ] = $job;
		self::save_jobs( $jobs );

		return $job;
	}

	/**
	 * Returns mock artifact metadata/link if job succeeded and link is not expired.
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function get_artifact_download( string $job_id, array $params = [] ) {
		$job = self::find_scoped_job( $job_id, $params['siteId'] ?? null );
		if ( is_wp_error( $job ) ) {
			return $job;
		}

		if ( 'SUCCEEDED' !== (string) $job['status'] || empty( $job['artifact'] ) || ! is_array( $job['artifact'] ) ) {
			return new \WP_Error( 'ARTIFACT_NOT_READY', 'خروجی آزمایشی برای این job آماده نیست.', [ 'status' => 409 ] );
		}

		$artifact   = $job['artifact'];
		$expires_at = (int) ( $artifact['expiresAt'] ?? 0 );
		if ( time() > $expires_at ) {
			return new \WP_Error( 'ARTIFACT_LINK_EXPIRED', 'لینک دانلود خروجی آزمایشی منقضی شده است.', [ 'status' => 410 ] );
		}

		return [
			'jobId'           => $job['jobId'],
			'siteId'          => $job['siteId'],
			'target'          => $job['target'],
			'isMock'          => true,
			'commercialReady' => false,
			'warning'         => $job['warning'],
			'artifact'        => $artifact,
		];
	}

	/**
	 * @param mixed $requested_site_id
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function find_scoped_job( string $job_id, $requested_site_id = null ) {
		$site_id    = (string) BuilderPairingService::get_site_identity()['siteId'];
		$site_check = self::assert_site_scope( $site_id, $requested_site_id );
		if ( is_wp_error( $site_check ) ) {
			return $site_check;
		}

		$jobs = self::load_jobs();
		if ( empty( $jobs[ $job_id ] ) || ! is_array( $jobs[ $job_id ] ) ) {
			return new \WP_Error( 'JOB_NOT_FOUND', 'job مورد نظر یافت نشد.', [ 'status' => 404 ] );
		}

		$job = $jobs[ $job_id ];
		if ( (string) ( $job['siteId'] ?? '' ) !== $site_id ) {
			return new \WP_Error( 'CROSS_SITE_REJECTED', 'دسترسی cross-site به job مجاز نیست.', [ 'status' => 403 ] );
		}

		return $job;
	}

	/**
	 * @param mixed $requested_site_id
	 * @return true|\WP_Error
	 */
	private static function assert_site_scope( string $site_id, $requested_site_id ) {
		if ( null !== $requested_site_id && '' !== trim( (string) $requested_site_id ) ) {
			if ( ! hash_equals( $site_id, trim( (string) $requested_site_id ) ) ) {
				return new \WP_Error( 'CROSS_SITE_REJECTED', 'شناسه سایت با این هاست مطابقت ندارد.', [ 'status' => 403 ] );
			}
		}
		return true;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private static function load_jobs(): array {
		$jobs = get_option( self::OPT_JOBS, [] );
		return is_array( $jobs ) ? $jobs : [];
	}

	/**
	 * @param array<string, array<string, mixed>> $jobs
	 */
	private static function save_jobs( array $jobs ): void {
		if ( count( $jobs ) > 100 ) {
			$jobs = array_slice( $jobs, -100, null, true );
		}
		update_option( self::OPT_JOBS, $jobs, false );
	}

	private static function generate_job_id(): string {
		$data    = random_bytes( 16 );
		$data[6] = chr( ord( $data[6] ) & 0x0f | 0x40 );
		$data[8] = chr( ord( $data[8] ) & 0x3f | 0x80 );
		return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $data ), 4 ) );
	}
}

}
