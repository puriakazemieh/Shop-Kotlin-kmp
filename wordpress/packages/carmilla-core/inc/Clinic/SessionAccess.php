<?php
namespace Carmilla\Core\Clinic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! interface_exists( __NAMESPACE__ . '\MeetingProvider', false ) ) {
	interface MeetingProvider {
		/** Must bind the grant to this viewer, enforce expiry and never record. */
		public function issue( int $appointment, int $viewer, int $deadline, bool $recording ): array;
	}
}

if ( ! class_exists( __NAMESPACE__ . '\SessionAccess', false ) ) {
	final class SessionAccess {
		/** Return the latest valid admission time, or zero when access is denied. */
		public static function deadline( int $id ): int {
			$user = get_current_user_id();
			if ( $user < 1 || $id < 1 || ! AppointmentBookingService::is_enabled()
				|| ! \Carmilla_Kernel::is_feature_active( 'clinic.consultation' )
				|| 'cb_appointment' !== get_post_type( $id ) || 'publish' !== get_post_status( $id )
				|| 'CONFIRMED' !== get_post_meta( $id, 'cb_status', true ) ) {
				return 0;
			}
			$tid = (int) get_post_meta( $id, 'cb_therapist_id', true );
			if ( $tid < 1 || 'cb_therapist' !== get_post_type( $tid ) || 'publish' !== get_post_status( $tid )
				|| 'IN_PERSON' === get_post_meta( $tid, 'cb_mode', true ) ) {
				return 0;
			}
			if ( (int) get_post_meta( $id, 'cb_user_id', true ) !== $user ) {
				$staff = get_post_meta( $tid, '_carmilla_therapist_ids', true );
				if ( ! current_user_can( 'carmilla_edit_appointments' ) || ! is_array( $staff ) || ! in_array( $user, $staff, true ) ) {
					return 0;
				}
			}
			$start = TherapistCatalogService::parse_slot_datetime(
				(string) get_post_meta( $id, 'cb_slot', true ), TherapistCatalogService::resolve_timezone( $tid )
			);
			$now = time();
			if ( ! $start || $now < $start->getTimestamp() - 600 ) {
				return 0;
			}
			$end = $start->getTimestamp() + 60 * TherapistCatalogService::session_minutes( $tid );
			return $now < $end && SessionCredit::valid( $id ) ? min( $end, $now + 120 ) : 0;
		}

		public static function available( int $id ): bool {
			return defined( 'CARMILLA_MEETING_HOST' ) && self::deadline( $id ) > 0 && has_filter( 'carmilla_meeting_provider' );
		}

		public static function issue( int $id ): ?array {
			try {
				$deadline = self::deadline( $id );
				if ( ! $deadline || ! defined( 'CARMILLA_MEETING_HOST' ) ) {
					return null;
				}
				$provider = apply_filters( 'carmilla_meeting_provider', null );
				if ( ! $provider instanceof MeetingProvider ) {
					return null;
				}
				$grant = $provider->issue( $id, get_current_user_id(), $deadline, false );
				$url = $grant['url'] ?? null;
				$expiry = $grant['expiresAt'] ?? null;
				if ( ! is_string( $url ) || ! is_int( $expiry ) || $expiry <= time() || $expiry > $deadline
					|| false !== ( $grant['recording'] ?? true ) || ! filter_var( $url, FILTER_VALIDATE_URL )
					|| ! str_starts_with( $url, 'https://' . CARMILLA_MEETING_HOST . '/' )
					|| wp_parse_url( $url, PHP_URL_HOST ) !== CARMILLA_MEETING_HOST || str_contains( $url, '\\' ) ) {
					return null;
				}
				return [ 'url' => $url, 'expiresAt' => $expiry, 'recording' => false ];
			} catch ( \Throwable $error ) {
				return null;
			}
		}

		public static function render_form( int $id ): void {
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="carmilla_join_session">
				<input type="hidden" name="appointment" value="<?php echo esc_attr( (string) $id ); ?>">
				<?php wp_nonce_field( 'carmilla_join_' . $id, '_wpnonce', false ); ?>
				<button type="submit">ورود به جلسه</button>
			</form>
			<?php
		}

		public static function enter(): void {
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );
			$id = isset( $_POST['appointment'] ) ? absint( $_POST['appointment'] ) : 0;
			check_admin_referer( 'carmilla_join_' . $id );
			$grant = self::issue( $id );
			if ( $grant ) {
				// issue() has already required the exact configured HTTPS origin.
				add_filter( 'allowed_redirect_hosts', static function ( $hosts ) {
					$hosts[] = CARMILLA_MEETING_HOST;
					return $hosts;
				} );
				if ( wp_safe_redirect( $grant['url'], 303 ) ) {
					exit;
				}
			}
			wp_die( 'ورود به جلسه در دسترس نیست.', '', [ 'response' => 403 ] );
		}
	}
	add_action( 'admin_post_carmilla_join_session', [ SessionAccess::class, 'enter' ] );
}
