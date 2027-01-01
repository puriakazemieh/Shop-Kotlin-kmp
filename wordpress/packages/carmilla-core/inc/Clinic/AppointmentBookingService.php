<?php
namespace Carmilla\Core\Clinic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/SessionCredit.php';
require_once __DIR__ . '/SessionAccess.php';
require_once __DIR__ . '/SessionMessages.php';
require_once __DIR__ . '/SessionFiles.php';
require_once __DIR__ . '/SessionRefund.php';

if ( ! class_exists( __NAMESPACE__ . '\AppointmentBookingService', false ) ) {

/**
 * Canonical Shared Appointment Booking, Cancellation & Management Service.
 *
 * Centralizes atomic slot locking via `{prefix}cb_bookings` (UNIQUE on
 * therapist_id + slot_time), cb_appointment CPT lifecycle, ownership checks,
 * receipts, and admin confirmation/completion across Theme-only, Plugin-only,
 * and Co-install modes.
 *
 * Independent of PsychTest (psych.tests) and private clinical files (P14).
 *
 * Part of Task P04-WORDPRESS-CODE-028A.
 */
class AppointmentBookingService {

	private static bool $table_ensured = false;

	/** Delayed cron never extends validity. Ignore already consumed or unrelated rows. */
	public static function purge_hold( int $meta_id ): void {
		$entry = get_metadata_by_mid( 'post', $meta_id );
		if ( ! $entry || '_carmilla_slot_hold' !== $entry->meta_key || ! is_string( $entry->meta_value ) ) {
			return;
		}
		$value = json_decode( $entry->meta_value, true );
		if ( isset( $value['until'] ) && $value['until'] <= time() ) {
			delete_metadata_by_mid( 'post', $meta_id );
		}
	}

	public static function is_enabled(): bool {
		return class_exists( '\Carmilla_Kernel' ) && \Carmilla_Kernel::is_booted()
			&& \Carmilla_Kernel::is_feature_active( 'clinic.booking' );
	}

	public static function can_manage_appointments(): bool {
		return self::is_enabled() && ( TherapistCatalogService::can_manage_therapists()
			|| current_user_can( 'carmilla_view_appointments' )
			|| current_user_can( 'carmilla_schedule_assigned' )
			|| current_user_can( 'carmilla_review_assigned' ) );
	}

	/** Each site maintains its own protected, role-specific lists of assigned user IDs. */
	private static function permits_appointment( int $id, string $action ): bool {
		if ( ! self::can_manage_appointments() || 'cb_appointment' !== get_post_type( $id )
			|| 'publish' !== get_post_status( $id ) || ! in_array( $action, [ 'read', 'confirm', 'complete' ], true ) ) {
			return false;
		}
		if ( TherapistCatalogService::can_manage_therapists() ) {
			return true;
		}
		$profile = (int) get_post_meta( $id, 'cb_therapist_id', true );
		$user = get_current_user_id();
		if ( $profile < 1 || $user < 1 || 'cb_therapist' !== get_post_type( $profile ) || 'publish' !== get_post_status( $profile ) ) {
			return false;
		}
		$rules = [
			'therapist' => 'read' === $action ? 'carmilla_view_appointments' : 'carmilla_edit_appointments',
			'reception' => 'complete' !== $action ? 'carmilla_schedule_assigned' : '',
			'supervisor' => 'read' === $action ? 'carmilla_review_assigned' : '',
		];
		foreach ( $rules as $role => $cap ) {
			if ( '' === $cap || ! current_user_can( $cap ) ) {
				continue;
			}
			$ids = get_post_meta( $profile, '_carmilla_' . $role . '_ids', true );
			if ( is_array( $ids ) && in_array( $user, $ids, true ) ) {
				return true;
			}
		}
		return false;
	}

	public static function bookings_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'cb_bookings';
	}

	/**
	 * Ensures the atomic slot lock table exists (idempotent; safe in Theme-only mode).
	 */
	public static function ensure_bookings_table(): void {
		if ( self::$table_ensured ) {
			return;
		}
		global $wpdb;
		if ( ! $wpdb ) {
			return;
		}
		$table   = self::bookings_table();
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		if ( $table !== $exists ) {
			$wpdb->query( $wpdb->prepare(
				'CREATE TABLE IF NOT EXISTS %i (
					id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
					therapist_id BIGINT UNSIGNED NOT NULL,
					slot_time VARCHAR(40) NOT NULL,
					appointment_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
					user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
					created_at DATETIME NOT NULL,
					PRIMARY KEY (id),
					UNIQUE KEY uniq_slot (therapist_id, slot_time)
				) ENGINE=InnoDB',
				$table
			) );
		}
		self::$table_ensured = true;
	}

	/** Check the full key, not just its name. A prefix or third column is not the slot lock. */
	public static function has_slot_constraint(): bool {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SHOW INDEX FROM %i', self::bookings_table() ), ARRAY_A );
		$keys = [];
		foreach ( (array) $rows as $row ) {
			if ( '0' === (string) $row['Non_unique'] ) {
				$keys[ $row['Key_name'] ][ (int) $row['Seq_in_index'] ] = null === $row['Sub_part'] ? $row['Column_name'] : null;
			}
		}
		foreach ( $keys as $columns ) {
			if ( 2 === count( $columns ) && 'therapist_id' === ( $columns[1] ?? '' ) && 'slot_time' === ( $columns[2] ?? '' ) ) {
				return true;
			}
		}
		return false;
	}

	/** Explicit maintenance after backup. Never reconcile conflicting appointments automatically. */
	public static function repair_slot_constraint(): bool {
		if ( 'cli' !== PHP_SAPI || ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( self::has_slot_constraint() ) {
			return true;
		}
		global $wpdb;
		$table = self::bookings_table();
		$conflict = $wpdb->get_var( $wpdb->prepare(
			'SELECT 1 FROM %i GROUP BY therapist_id, slot_time HAVING COUNT(*) > 1 LIMIT 1', $table
		) );
		if ( $wpdb->last_error || null !== $conflict ) {
			return false;
		}
		return false !== $wpdb->query( $wpdb->prepare(
			'ALTER TABLE %i ADD UNIQUE KEY uniq_slot (therapist_id, slot_time)', $table
		) ) && self::has_slot_constraint();
	}

	/**
	 * Books an appointment atomically using InnoDB transaction + UNIQUE slot lock.
	 * Accepts either canonical `{ slotId, notes }` or legacy `{ therapistId, slot, notes }`.
	 *
	 * @param int                  $user_id
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function book( int $user_id, array $params, bool $hold_only = false, ?int $move_id = null ) {
		if ( ! self::is_enabled() ) {
			return new \WP_Error( 'FEATURE_DISABLED', 'این قابلیت در حال حاضر غیرفعال است', [ 'status' => 403 ] );
		}
		if ( $user_id < 1 ) {
			return new \WP_Error( 'UNAUTHORIZED', 'ابتدا وارد شوید', [ 'status' => 401 ] );
		}

		if ( null !== $move_id && ( $move_id < 1 || $hold_only || 'cb_appointment' !== get_post_type( $move_id )
			|| 'publish' !== get_post_status( $move_id ) || (int) get_post_meta( $move_id, 'cb_user_id', true ) !== $user_id ) ) {
			return new \WP_Error( 'NOT_FOUND', 'نوبت یافت نشد', [ 'status' => 404 ] );
		}
		$notes   = isset( $params['notes'] ) && \Carmilla_Kernel::is_feature_active( 'clinic.records' ) ? sanitize_text_field( (string) $params['notes'] ) : null;
		if ( null !== $notes && '' !== $notes && ! ClinicalStorage::available() ) {
			return new \WP_Error( 'CLINIC_STORAGE_UNAVAILABLE', 'ذخیره یادداشت در دسترس نیست.', [ 'status' => 503 ] );
		}
		$slot_id = isset( $params['slotId'] ) ? (int) $params['slotId'] : 0;

		if ( $slot_id > 0 ) {
			list( $tid, $index ) = TherapistCatalogService::decode_slot( $slot_id );
		} else {
			$tid        = isset( $params['therapistId'] ) ? (int) $params['therapistId'] : 0;
			$slot_input = isset( $params['slot'] ) ? trim( (string) $params['slot'] ) : '';
			$index      = -1;
			if ( $tid > 0 && '' !== $slot_input ) {
				foreach ( TherapistCatalogService::future_slots( $tid ) as $i => $s ) {
					if ( $s === $slot_input ) {
						$index = (int) $i;
						break;
					}
				}
			}
		}

		$therapist = $tid > 0 ? get_post( $tid ) : null;
		if ( ! $therapist || 'cb_therapist' !== $therapist->post_type || 'publish' !== $therapist->post_status ) {
			return new \WP_Error( 'NOT_FOUND', 'درمانگر یافت نشد', [ 'status' => 404 ] );
		}

		$slots = TherapistCatalogService::future_slots( $tid );
		if ( $index < 0 || ! isset( $slots[ $index ] ) ) {
			return new \WP_Error( 'INVALID_SLOT', 'این بازه معتبر نیست', [ 'status' => 400 ] );
		}
		$slot_time = $slots[ $index ];

		global $wpdb;
		$table = self::bookings_table();
		$wpdb->last_error = '';
		$engines = $wpdb->get_results( $wpdb->prepare(
			'SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (%s,%s,%s)',
			$wpdb->posts, $wpdb->postmeta, $table
		), ARRAY_A );
		if ( $wpdb->last_error !== '' || ! is_array( $engines ) || count( $engines ) !== 3 || ! self::has_slot_constraint() ) {
			return new \WP_Error( 'BOOKING_UNAVAILABLE', 'رزرو در حال حاضر در دسترس نیست', [ 'status' => 503 ] );
		}
		foreach ( $engines as $engine ) {
			if ( strcasecmp( (string) $engine['ENGINE'], 'InnoDB' ) !== 0 ) {
				return new \WP_Error( 'BOOKING_UNAVAILABLE', 'رزرو در حال حاضر در دسترس نیست', [ 'status' => 503 ] );
			}
		}

		if ( $wpdb->query( 'START TRANSACTION' ) === false ) {
			return new \WP_Error( 'BOOKING_UNAVAILABLE', 'رزرو در حال حاضر در دسترس نیست', [ 'status' => 503 ] );
		}

		$appt_id = 0;
		try {
			$wpdb->last_error = '';
			// Serialize competing redemptions before taking any provider or postmeta locks.
			if ( ! $hold_only && null === $move_id && SessionCredit::required( $tid ) ) {
				$buyer = $wpdb->get_var( $wpdb->prepare(
					'SELECT ID FROM %i WHERE ID=%d FOR UPDATE', $wpdb->users, $user_id
				) );
				if ( (int) $buyer !== $user_id || $wpdb->last_error ) {
					throw new \RuntimeException( 'buyer_lock' );
				}
			}
			// Serialize hold checks and conversion on the provider row. The existing
			// unique constraint remains authoritative for legacy writers.
			$published = $wpdb->get_var( $wpdb->prepare(
				"SELECT ID FROM %i WHERE ID=%d AND post_type='cb_therapist' AND post_status='publish' FOR UPDATE",
				$wpdb->posts, $tid
			) );
			if ( ! $published || $wpdb->last_error ) {
				throw new \RuntimeException( 'profile_lock' );
			}
			wp_cache_delete( $tid, 'post_meta' );
			if ( $slot_time !== ( TherapistCatalogService::future_slots( $tid )[ $index ] ?? null ) ) {
				$wpdb->query( 'ROLLBACK' );
				return new \WP_Error( 'SLOT_CHANGED', 'زمان انتخابی تغییر کرده است.', [ 'status' => 409 ] );
			}
			$holds = $wpdb->get_results( $wpdb->prepare(
				"SELECT meta_id,meta_value FROM %i WHERE post_id=%d AND meta_key='_carmilla_slot_hold' FOR UPDATE",
				$wpdb->postmeta, $tid
			) );
			if ( ! is_array( $holds ) || $wpdb->last_error ) {
				throw new \RuntimeException( 'hold_read' );
			}
			$now = time();
			$requested = $params['holdId'] ?? null;
			if ( null !== $requested && ! is_int( $requested ) && ! is_string( $requested ) ) {
				$wpdb->query( 'ROLLBACK' );
				return new \WP_Error( 'HOLD_INVALID', 'شناسه رزرو معتبر نیست.', [ 'status' => 400 ] );
			}
			$claimed = false;
			foreach ( $holds as $entry ) {
				$hold = json_decode( $entry->meta_value, true );
				if ( ! isset( $hold['until'], $hold['owner'], $hold['slot'] ) ) {
					throw new \RuntimeException( 'hold_invalid' );
				}
				if ( $hold['until'] > $now ) {
					if ( $hold['slot'] !== $slot_time ) {
						if ( $hold_only && $user_id === $hold['owner'] ) {
							$wpdb->query( 'ROLLBACK' );
							return new \WP_Error( 'HOLD_LIMIT', 'ابتدا رزرو موقت فعلی را تکمیل کنید.', [ 'status' => 409 ] );
						}
						continue;
					}
					if ( $hold_only || $hold['owner'] !== $user_id || (string) $requested !== (string) $entry->meta_id ) {
						$wpdb->query( 'ROLLBACK' );
						return new \WP_Error( 'SLOT_TAKEN', 'این زمان موقتاً در اختیار کاربر است.', [ 'status' => 409 ] );
					}
					$claimed = true;
				}
				if ( 1 !== $wpdb->delete( $wpdb->postmeta, [ 'meta_id' => $entry->meta_id ], [ '%d' ] ) ) {
					throw new \RuntimeException( 'hold_release' );
				}
			}
			if ( null !== $requested && ! $claimed ) {
				$wpdb->query( 'ROLLBACK' );
				return new \WP_Error( 'HOLD_INVALID', 'مهلت رزرو معتبر نیست.', [ 'status' => 409 ] );
			}
			if ( $hold_only || null !== $move_id ) {
				$taken = $wpdb->get_var( $wpdb->prepare(
					'SELECT id FROM %i WHERE therapist_id=%d AND slot_time=%s FOR UPDATE', $table, $tid, $slot_time
				) );
				if ( $wpdb->last_error ) {
					throw new \RuntimeException( 'slot_read' );
				}
				if ( $taken ) {
					$wpdb->query( 'ROLLBACK' );
					return new \WP_Error( 'SLOT_TAKEN', 'این زمان رزرو شده است.', [ 'status' => 409 ] );
				}
				if ( null !== $move_id ) {
					$appt_id = $move_id;
					$previous = $params['previousSlot'] ?? null;
					if ( ! is_string( $previous ) || ! SessionCredit::valid( $move_id ) || ! self::move_locked( $move_id, $tid, $user_id, $previous, $slot_time ) ) {
						$wpdb->query( 'ROLLBACK' );
						return self::conflict();
					}
					if ( false === $wpdb->query( 'COMMIT' ) ) {
						throw new \RuntimeException( 'move_commit' );
					}
					wp_cache_delete( $tid, 'post_meta' );
					wp_cache_delete( 'booked_slots_' . $tid, 'carmilla_clinic_slots' );
					clean_post_cache( $move_id );
					return self::appointment_dto( get_post( $move_id ) );
				}
				$until = min( $now + 300, TherapistCatalogService::parse_slot_datetime(
					$slot_time, TherapistCatalogService::resolve_timezone( $tid )
				)->getTimestamp() );
				$created = $wpdb->insert( $wpdb->postmeta, [
					'post_id' => $tid, 'meta_key' => '_carmilla_slot_hold',
					'meta_value' => wp_json_encode( [ 'until' => $until, 'slot' => $slot_time, 'owner' => $user_id ] ),
				] );
				$hold_id = (int) $wpdb->insert_id;
				if ( 1 !== $created || ! $hold_id || false === $wpdb->query( 'COMMIT' ) ) {
					throw new \RuntimeException( 'hold_write' );
				}
				wp_cache_delete( $tid, 'post_meta' );
				wp_schedule_single_event( $until, 'carmilla_expire_slot_hold', [ $hold_id ] );
				return [ 'holdId' => $hold_id, 'expiresAt' => $until ];
			}
			$credit = [];
			if ( SessionCredit::required( $tid ) ) {
				$credit = SessionCredit::available( $tid, $user_id, true );
				if ( ! $credit ) {
					$wpdb->query( 'ROLLBACK' );
					return new \WP_Error( 'SESSION_PAYMENT_REQUIRED', 'اعتبار پرداخت‌شدهٔ جلسه لازم است.', [ 'status' => 402 ] );
				}
			}
			$inserted = $wpdb->query( $wpdb->prepare(
				'INSERT IGNORE INTO %i (therapist_id, slot_time, user_id, created_at) VALUES (%d, %s, %d, %s)',
				$table, $tid, $slot_time, $user_id, current_time( 'mysql', true )
			) );
			if ( $inserted === 0 && $wpdb->last_error === '' ) {
				$wpdb->query( 'ROLLBACK' );
				return new \WP_Error( 'SLOT_TAKEN', 'این بازه هم‌اکنون رزرو شد', [ 'status' => 409 ] );
			}
			if ( $inserted !== 1 || $wpdb->last_error !== '' ) {
				throw new \RuntimeException( 'slot_lock' );
			}
			$booking_id = (int) $wpdb->insert_id;
			if ( $booking_id < 1 ) {
				throw new \RuntimeException( 'slot_lock_id' );
			}

			$appt_id = wp_insert_post( [
				'post_type'   => 'cb_appointment',
				'post_status' => 'publish',
				'post_title'  => 'نوبت ' . get_the_title( $therapist ) . ' — ' . $slot_time,
				'post_author' => $user_id,
			], true );
			if ( is_wp_error( $appt_id ) || ! is_int( $appt_id ) || $appt_id < 1 ) {
				throw new \RuntimeException( 'appointment_post' );
			}
			foreach ( [ 'cb_therapist_id' => $tid, 'cb_user_id' => $user_id, 'cb_slot' => $slot_time, 'cb_status' => 'PENDING' ] as $key => $value ) {
				if ( update_post_meta( $appt_id, $key, $value ) === false ) {
					throw new \RuntimeException( 'appointment_meta' );
				}
			}
			if ( $credit && ! SessionCredit::claim( $appt_id, $credit ) ) {
				$wpdb->query( 'ROLLBACK' );
				clean_post_cache( $appt_id );
				return new \WP_Error( 'CREDIT_USED', 'این اعتبار قبلاً مصرف شده است.', [ 'status' => 409 ] );
			}
			if ( null !== $notes && '' !== $notes ) {
				$stored = ClinicalStorage::seal( [ 'note' => $notes ], "booking/$appt_id/$user_id" );
				if ( null === $stored || ! update_post_meta( $appt_id, 'cb_notes', $stored ) ) {
					throw new \RuntimeException( 'appointment_notes' );
				}
			}
			if ( $wpdb->update( $table, [ 'appointment_id' => $appt_id ], [ 'id' => $booking_id ], [ '%d' ], [ '%d' ] ) !== 1 ) {
				throw new \RuntimeException( 'slot_link' );
			}
			$linked = $wpdb->get_var( $wpdb->prepare(
				'SELECT appointment_id FROM %i WHERE id=%d AND therapist_id=%d AND user_id=%d',
				$table, $booking_id, $tid, $user_id
			) );
			if ( $wpdb->last_error !== '' || (int) $linked !== $appt_id ) {
				throw new \RuntimeException( 'slot_link_check' );
			}
			$appointment = get_post( $appt_id );
			if ( ! $appointment instanceof \WP_Post ) {
				throw new \RuntimeException( 'appointment_read' );
			}
			$dto = self::appointment_dto( $appointment );
			if ( $wpdb->query( 'COMMIT' ) === false ) {
				throw new \RuntimeException( 'booking_commit' );
			}
			if ( $credit ) {
				wp_cache_delete( 'notoptions', 'options' );
				wp_cache_delete( '_carmilla_session_used_' . array_key_first( $credit ), 'options' );
			}
			if ( function_exists( 'wp_cache_delete' ) ) {
				wp_cache_delete( $tid, 'post_meta' );
				wp_cache_delete( 'booked_slots_' . $tid, 'carmilla_clinic_slots' );
			}
			return $dto;
		} catch ( \Throwable $error ) {
			$wpdb->query( 'ROLLBACK' );
			if ( is_int( $appt_id ) && $appt_id > 0 ) {
				clean_post_cache( $appt_id );
				wp_cache_delete( $appt_id, 'post_meta' );
			}
			return new \WP_Error( 'BOOKING_UNAVAILABLE', 'رزرو در حال حاضر در دسترس نیست', [ 'status' => 503 ] );
		}
	}

	/** Caller holds the profile and destination locks and owns the transaction. */
	private static function move_locked( int $id, int $tid, int $user, string $from, string $to ): bool {
		global $wpdb;
		$table = self::bookings_table();
		$lock = $wpdb->get_var( $wpdb->prepare(
			'SELECT id FROM %i WHERE therapist_id=%d AND slot_time=%s AND user_id=%d AND appointment_id=%d FOR UPDATE',
			$table, $tid, $from, $user, $id
		) );
		if ( $wpdb->last_error || ! $lock ) {
			return false;
		}
		$states = $wpdb->get_col( $wpdb->prepare(
			"SELECT meta_value FROM %i WHERE post_id=%d AND meta_key='cb_status' FOR UPDATE",
			$wpdb->postmeta, $id
		) );
		if ( $wpdb->last_error || 1 !== count( $states ) || ! in_array( $states[0], [ 'PENDING', 'CONFIRMED' ], true ) ) {
			return false;
		}
		wp_cache_delete( $id, 'post_meta' );
		$start = TherapistCatalogService::parse_slot_datetime( $from, TherapistCatalogService::resolve_timezone( $tid ) );
		if ( ! $start || $start->getTimestamp() <= time() || $from !== get_post_meta( $id, 'cb_slot', true )
			|| $tid !== (int) get_post_meta( $id, 'cb_therapist_id', true ) || $user !== (int) get_post_meta( $id, 'cb_user_id', true ) ) {
			return false;
		}
		if ( 1 !== $wpdb->update( $table, [ 'slot_time' => $to ], [ 'id' => $lock ], [ '%s' ], [ '%d' ] )
			|| ! update_post_meta( $id, 'cb_slot', $to, $from )
			|| ( 'CONFIRMED' === $states[0] && ! self::change_status( $id, 'CONFIRMED', 'PENDING' ) )
			|| ( metadata_exists( 'post', $id, 'cb_video_url' ) && ! delete_post_meta( $id, 'cb_video_url' ) ) ) {
			throw new \RuntimeException( 'move_failed' );
		}
		return true;
	}

	/**
	 * Cancels an appointment atomically, preserving status and releasing slot lock.
	 *
	 * @return true|\WP_Error
	 */
	public static function cancel( int $appointment_id, int $user_id ) {
		if ( ! self::is_enabled() ) {
			return new \WP_Error( 'FEATURE_DISABLED', 'این قابلیت در حال حاضر غیرفعال است', [ 'status' => 403 ] );
		}

		$appt = get_post( $appointment_id );
		if ( ! $appt || 'cb_appointment' !== $appt->post_type || (int) get_post_meta( $appt->ID, 'cb_user_id', true ) !== $user_id ) {
			return new \WP_Error( 'NOT_FOUND', 'نوبت یافت نشد', [ 'status' => 404 ] );
		}

		$tid   = (int) get_post_meta( $appt->ID, 'cb_therapist_id', true );
		$slot  = (string) get_post_meta( $appt->ID, 'cb_slot', true );
		$table = self::bookings_table();
		if ( $tid < 1 || '' === $slot ) {
			return new \WP_Error( 'CANCELLATION_UNAVAILABLE', 'لغو نوبت در دسترس نیست', [ 'status' => 503 ] );
		}

		global $wpdb;
		$wpdb->last_error = '';
		$engines = $wpdb->get_results( $wpdb->prepare(
			'SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (%s,%s)',
			$wpdb->postmeta, $table
		), ARRAY_A );
		if ( $wpdb->last_error !== '' || ! is_array( $engines ) || count( $engines ) !== 2 ) {
			return new \WP_Error( 'CANCELLATION_UNAVAILABLE', 'لغو نوبت در دسترس نیست', [ 'status' => 503 ] );
		}
		foreach ( $engines as $engine ) {
			if ( strcasecmp( (string) $engine['ENGINE'], 'InnoDB' ) !== 0 ) {
				return new \WP_Error( 'CANCELLATION_UNAVAILABLE', 'لغو نوبت در دسترس نیست', [ 'status' => 503 ] );
			}
		}

		if ( $wpdb->query( 'START TRANSACTION' ) === false ) {
			return new \WP_Error( 'CANCELLATION_UNAVAILABLE', 'لغو نوبت در دسترس نیست', [ 'status' => 503 ] );
		}

		try {
			$wpdb->last_error = '';
			$lock = $wpdb->get_row( $wpdb->prepare(
				'SELECT id,appointment_id FROM %i WHERE therapist_id=%d AND slot_time=%s FOR UPDATE',
				$table, $tid, $slot
			), ARRAY_A );
			if ( $wpdb->last_error !== '' || ( $lock && (int) $lock['appointment_id'] !== $appt->ID ) ) {
				throw new \RuntimeException( 'slot_lock' );
			}
			$wpdb->last_error = '';
			$status = $wpdb->get_var( $wpdb->prepare(
				"SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='cb_status' ORDER BY meta_id DESC LIMIT 1 FOR UPDATE",
				$appt->ID
			) );
			if ( $wpdb->last_error !== '' || ! is_string( $status ) || ( ! $lock && $status !== 'CANCELLED' ) ) {
				throw new \RuntimeException( 'appointment_status' );
			}
			if ( ! in_array( $status, [ 'PENDING', 'CONFIRMED', 'CANCELLED' ], true ) ) {
				$wpdb->query( 'ROLLBACK' );
				return self::conflict();
			}
			if ( $status !== 'CANCELLED' && update_post_meta( $appt->ID, 'cb_status', 'CANCELLED' ) === false ) {
				throw new \RuntimeException( 'status_update' );
			}
			if ( $lock && $wpdb->delete( $table, [ 'id' => (int) $lock['id'] ], [ '%d' ] ) !== 1 ) {
				throw new \RuntimeException( 'slot_release' );
			}
			if ( $wpdb->query( 'COMMIT' ) === false ) {
				throw new \RuntimeException( 'cancel_commit' );
			}
			if ( function_exists( 'wp_cache_delete' ) ) {
				wp_cache_delete( 'booked_slots_' . $tid, 'carmilla_clinic_slots' );
			}
			return true;
		} catch ( \Throwable $error ) {
			$wpdb->query( 'ROLLBACK' );
			wp_cache_delete( $appt->ID, 'post_meta' );
			return new \WP_Error( 'CANCELLATION_UNAVAILABLE', 'لغو نوبت در دسترس نیست', [ 'status' => 503 ] );
		}
	}

	/**
	 * Lists appointments owned by the given user.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function my_appointments( int $user_id ): array {
		if ( $user_id < 1 ) {
			return [];
		}
		$posts = get_posts( [
			'post_type'   => 'cb_appointment',
			'post_status' => 'publish',
			'numberposts' => 100,
			'meta_key'    => 'cb_user_id',
			'meta_value'  => $user_id,
			'orderby'     => 'date',
			'order'       => 'DESC',
		] );
		$out = [];
		foreach ( $posts as $p ) {
			if ( $p instanceof \WP_Post ) {
				$out[] = self::appointment_dto( $p );
			}
		}
		return $out;
	}

	/**
	 * Returns receipt for an appointment owned by the given user.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function receipt( int $appointment_id, int $user_id ) {
		if ( ! self::is_enabled() ) {
			return new \WP_Error( 'FEATURE_DISABLED', 'این قابلیت در حال حاضر غیرفعال است', [ 'status' => 403 ] );
		}
		$appt = get_post( $appointment_id );
		if ( ! $appt || 'cb_appointment' !== $appt->post_type || (int) get_post_meta( $appt->ID, 'cb_user_id', true ) !== $user_id ) {
			return new \WP_Error( 'NOT_FOUND', 'نوبت یافت نشد', [ 'status' => 404 ] );
		}
		$tid    = (int) get_post_meta( $appt->ID, 'cb_therapist_id', true );
		$slot   = (string) get_post_meta( $appt->ID, 'cb_slot', true );
		$status = (string) ( get_post_meta( $appt->ID, 'cb_status', true ) ?: 'PENDING' );
		$user   = get_userdata( $user_id );
		$tz     = TherapistCatalogService::resolve_timezone( $tid );
		$dt     = TherapistCatalogService::parse_slot_datetime( $slot, $tz );

		return [
			'appointmentId'          => (int) $appt->ID,
			'patientName'            => $user ? $user->display_name : '',
			'therapistName'          => get_the_title( $tid ),
			'therapistSpecialty'     => get_post_meta( $tid, 'cb_specialty', true ) ?: null,
			'specialty'              => get_post_meta( $tid, 'cb_specialty', true ) ?: null,
			'sessionMode'            => get_post_meta( $tid, 'cb_mode', true ) ?: 'ONLINE',
			'sessionDate'            => $dt ? $dt->format( 'c' ) : gmdate( 'c', strtotime( $slot ) ?: time() ),
			'slot'                   => $slot,
			'status'                 => $status,
			'sessionDurationMinutes' => TherapistCatalogService::session_minutes( $tid ),
		] + SessionRefund::summary( $appointment_id );
	}

	/**
	 * Lists all appointments for admin management.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function admin_list_appointments(): array {
		$posts = get_posts( [
			'post_type'   => 'cb_appointment',
			'post_status' => 'publish',
			'numberposts' => 300,
			'orderby'     => 'date',
			'order'       => 'DESC',
		] );
		$out = [];
		foreach ( $posts as $p ) {
			if ( ! $p instanceof \WP_Post || ! self::permits_appointment( $p->ID, 'read' ) ) {
				continue;
			}
			$dto           = self::appointment_dto( $p );
			$dto['userId'] = (int) get_post_meta( $p->ID, 'cb_user_id', true );
			// Scheduling and supervision do not authorize clinical notes or session links.
			$dto['notes'] = null;
			$dto['videoRoomUrl'] = null;
			$dto['canJoin'] = false;
			$out[] = $dto;
		}
		return $out;
	}

	/**
	 * Admin confirms an appointment (optional videoRoomUrl).
	 *
	 * @param array<string, mixed> $params
	 * @return true|\WP_Error
	 */
	public static function admin_confirm_appointment( int $appointment_id, array $params = [] ) {
		if ( ! self::permits_appointment( $appointment_id, 'confirm' ) ) {
			return new \WP_Error( 'NOT_FOUND', 'نوبت یافت نشد', [ 'status' => 404 ] );
		}
		if ( ! empty( $params['videoRoomUrl'] ) && ! TherapistCatalogService::can_manage_therapists() ) {
			return new \WP_Error( 'NOT_FOUND', 'نوبت یافت نشد', [ 'status' => 404 ] );
		}
		// Conditional updates include the source state in the SQL predicate.
		if ( ! SessionCredit::valid( $appointment_id ) || ! self::change_status( $appointment_id, 'PENDING', 'CONFIRMED' ) ) {
			return self::conflict();
		}
		return true;
	}

	private static function change_status( int $id, string $from, string $to ): bool {
		// update_post_meta creates missing keys even with prev_value set.
		return [ $from ] === get_post_meta( $id, 'cb_status' )
			&& update_post_meta( $id, 'cb_status', $to, $from );
	}

	private static function conflict(): \WP_Error {
		return new \WP_Error( 'INVALID_TRANSITION', 'وضعیت نوبت اجازهٔ این تغییر را نمی‌دهد.', [ 'status' => 409 ] );
	}

	public static function admin_no_show( int $id ) {
		if ( ! self::permits_appointment( $id, 'complete' ) ) {
			return new \WP_Error( 'NOT_FOUND', 'نوبت یافت نشد', [ 'status' => 404 ] );
		}
		$tid = (int) get_post_meta( $id, 'cb_therapist_id', true );
		$start = TherapistCatalogService::parse_slot_datetime(
			(string) get_post_meta( $id, 'cb_slot', true ), TherapistCatalogService::resolve_timezone( $tid )
		);
		if ( ! $start || $start->getTimestamp() + 60 * TherapistCatalogService::session_minutes( $tid ) > time() ) {
			return self::conflict();
		}
		return self::change_status( $id, 'CONFIRMED', 'NO_SHOW' ) ? true : self::conflict();
	}

	/**
	 * Admin marks an appointment completed.
	 *
	 * @return true|\WP_Error
	 */
	public static function admin_complete_appointment( int $appointment_id ) {
		if ( ! self::permits_appointment( $appointment_id, 'complete' ) ) {
			return new \WP_Error( 'NOT_FOUND', 'نوبت یافت نشد', [ 'status' => 404 ] );
		}
		return self::change_status( $appointment_id, 'CONFIRMED', 'COMPLETED' ) ? true : self::conflict();
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function appointment_dto( \WP_Post $appt ): array {
		$tid    = (int) get_post_meta( $appt->ID, 'cb_therapist_id', true );
		$slot   = (string) get_post_meta( $appt->ID, 'cb_slot', true );
		$note = null;
		if ( get_current_user_id() > 0 && get_current_user_id() === (int) get_post_meta( $appt->ID, 'cb_user_id', true )
			&& \Carmilla_Kernel::is_feature_active( 'clinic.records' ) ) {
			$value = get_post_meta( $appt->ID, 'cb_notes', true );
			$owner = get_current_user_id();
			$data = is_string( $value ) ? ClinicalStorage::open( $value, "booking/{$appt->ID}/$owner" ) : null;
			$note = is_string( $data['note'] ?? null ) ? $data['note'] : null;
		}
		$status = (string) ( get_post_meta( $appt->ID, 'cb_status', true ) ?: 'PENDING' );
		$tz     = TherapistCatalogService::resolve_timezone( $tid );
		$dt     = TherapistCatalogService::parse_slot_datetime( $slot, $tz );
		$ts     = $dt ? $dt->getTimestamp() : ( strtotime( $slot ) ?: time() );

		return [
			'id'                => (int) $appt->ID,
			'therapistId'       => $tid,
			'therapistName'     => get_the_title( $tid ),
			'therapistPhotoUrl' => get_the_post_thumbnail_url( $tid, 'medium' ) ?: null,
			'status'            => $status,
			'slot'              => $slot,
			'dayLabel'          => $dt ? $dt->format( 'Y-m-d' ) : gmdate( 'Y-m-d', $ts ),
			'timeLabel'         => $dt ? $dt->format( 'H:i' ) : gmdate( 'H:i', $ts ),
			'videoRoomUrl'      => null,
			'canJoin'           => SessionAccess::available( $appt->ID ),
			'notes'             => $note,
			'mode'              => get_post_meta( $tid, 'cb_mode', true ) ?: 'ONLINE',
		];
	}
}

if ( function_exists( 'add_action' ) ) {
	add_filter( 'register_post_type_args', static function ( $args, $type ) {
		if ( 'cb_appointment' === $type ) {
			$args['can_export'] = false;
			$args['show_in_rest'] = false;
		}
		return $args;
	}, 100, 2 );
	add_filter( 'is_protected_meta', static function ( $protected, $key, $type ) {
		return $protected || ( 'post' === $type && in_array( strtolower( $key ), [ 'cb_notes', 'cb_notes_list' ], true ) );
	}, 10, 3 );
	add_filter( 'wxr_export_skip_postmeta', static function ( $skip, $key ) {
		return $skip || in_array( strtolower( $key ), [ 'cb_notes', 'cb_notes_list' ], true );
	}, 10, 2 );
	add_action( 'carmilla_expire_slot_hold', [ AppointmentBookingService::class, 'purge_hold' ] );
}
}
