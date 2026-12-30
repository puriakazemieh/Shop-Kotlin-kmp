<?php
namespace Carmilla\Core\Academy;

use Carmilla\Core\Messaging\MessageSender;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Only opaque identifiers go to the local task queue. No recipients or message text. */
final class AcademyNotices {
	private const HOOK = 'carmilla_academy_notify';
	private const MESSAGES = [
		'enrolled'  => 'ثبت‌نام آموزشی شما انجام شد.',
		'due'       => 'موعد آموزشی شما نزدیک است.',
		'completed' => 'تکمیل آموزش شما ثبت شد.',
	];

	private static function preference(): string {
		return 'carmilla_academy_mail_' . get_current_blog_id();
	}

	public static function profile( $user ): void {
		if ( get_current_user_id() !== (int) $user->ID || ! CourseCatalogService::is_enabled() ) {
			return;
		}
		wp_nonce_field( 'carmilla_notice_preference', 'carmilla_notice_nonce' );
		?>
		<h2>اعلان‌های آموزش</h2>
		<label><input type="checkbox" name="carmilla_notice_enabled" value="1" <?php checked( (bool) get_user_meta( $user->ID, self::preference(), true ) ); ?>>
			ایمیل ثبت‌نام، یادآوری موعد و پایان دوره را دریافت کنم</label>
		<?php
	}

	public static function update( int $user ): void {
		if ( $user !== get_current_user_id() || ! isset( $_POST['carmilla_notice_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['carmilla_notice_nonce'] ) ), 'carmilla_notice_preference' ) ) {
			return;
		}
		$key = self::preference();
		if ( ! isset( $_POST['carmilla_notice_enabled'] ) || '1' !== sanitize_text_field( wp_unslash( $_POST['carmilla_notice_enabled'] ) ) ) {
			delete_user_meta( $user, $key );
		} elseif ( ! get_user_meta( $user, $key, true ) && CourseCatalogService::is_enabled() ) {
			update_user_meta( $user, $key, wp_generate_uuid4() );
		}
	}

	public static function registered( int $user, int $course, int $until = 0 ): void {
		self::queue( $user, $course, 'enrolled' );
		$due = (int) get_post_meta( $course, 'cb_course_due_at', true );
		if ( $until && ( ! $due || $until < $due ) ) {
			$due = $until;
		}
		if ( $due > time() ) {
			self::queue( $user, $course, 'due', 0, $due );
		}
	}

	public static function queue( int $user, int $course, string $type, int $retry = 0, int $due = 0 ): void {
		$consent = get_user_meta( $user, self::preference(), true );
		if ( ! $consent || ! isset( self::MESSAGES[ $type ] ) ) {
			return;
		}
		$args = [ $user, $course, $type, $retry, $due, $consent ];
		$when = $retry ? time() + 60 * ( 2 ** ( $retry - 1 ) ) : max( time(), $due - DAY_IN_SECONDS );
		if ( function_exists( 'as_schedule_single_action' ) && did_action( 'action_scheduler_init' ) ) {
			// Older AS stores compare only hook and group for unique jobs.
			// The identity here includes recipient, course, event and retry.
			if ( as_next_scheduled_action( self::HOOK, $args, 'carmilla-academy' )
				|| as_schedule_single_action( $when, self::HOOK, $args, 'carmilla-academy' ) ) {
				return;
			}
		}
		wp_schedule_single_event( $when, self::HOOK, $args );
	}

	public static function deliver( int $user, int $course, string $type, int $retry, int $due, string $consent ): void {
		if ( empty( $consent ) || ! isset( self::MESSAGES[ $type ] )
			|| $consent !== get_user_meta( $user, self::preference(), true )
			|| ! CourseCatalogService::is_course_accessible( $course, $user ) ) {
			return;
		}
		if ( 'due' === $type ) {
			$policy = get_user_meta( $user, "cb_course_policy_$course", true );
			$progress = get_user_meta( $user, "cb_course_prog_$course", true );
			$total = count( CourseCatalogService::parse_lessons( $course ) );
			if ( $due <= time() || ( $total && is_array( $progress ) && count( $progress ) >= $total )
				|| ( (int) get_post_meta( $course, 'cb_course_due_at', true ) !== $due && ( $policy['until'] ?? null ) !== $due ) ) {
				return;
			}
		}
		$recipient = get_userdata( $user );
		if ( ! $recipient || ! is_email( $recipient->user_email ) ) {
			return;
		}
		try {
			$sent = MessageSender::send_email( $recipient->user_email, 'اعلان آموزش', self::MESSAGES[ $type ] );
		} catch ( \Throwable $ignored ) {
			$sent = false;
		}
		if ( true !== $sent && $retry < 3 && $consent === get_user_meta( $user, self::preference(), true ) ) {
			self::queue( $user, $course, $type, $retry + 1, $due );
		}
	}
}

add_action( 'carmilla_academy_notify', [ AcademyNotices::class, 'deliver' ], 10, 6 );
add_action( 'show_user_profile', [ AcademyNotices::class, 'profile' ] );
add_action( 'personal_options_update', [ AcademyNotices::class, 'update' ] );
add_action( 'woocommerce_edit_account_form', static function () {
	AcademyNotices::profile( wp_get_current_user() );
} );
add_action( 'woocommerce_save_account_details', [ AcademyNotices::class, 'update' ] );
