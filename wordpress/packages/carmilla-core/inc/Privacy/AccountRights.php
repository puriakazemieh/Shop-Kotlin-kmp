<?php
namespace Carmilla\Core\Privacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\AccountRights', false ) ) {
	final class AccountRights {
		public static function columns( array $columns ): array {
			$columns['carmilla_account'] = 'حساب فروشگاه';
			return $columns;
		}

		public static function account_step( $column, $request ): void {
			if ( 'carmilla_account' !== $column || empty( $request->request_data['carmilla_delete_account'] ) ) {
				return;
			}
			if ( 'request-completed' === $request->status ) {
				echo 'پس از بررسی نگهداری قانونی، بستن حساب را در بخش کاربران بررسی کنید.';
			} else {
				echo 'درخواست حذف حساب و داده‌ها. پیش از حذف، تأیید مالک و تکمیل پاک‌سازی داده‌ها الزامی است.';
			}
		}

		public static function render(): void {
			if ( 'privacy' !== ( $_GET['carmilla_account'] ?? '' ) ) {
				return;
			}

			nocache_headers();
			send_frame_options_header();
			header( 'Referrer-Policy: no-referrer' );
			header( 'Content-Type: text/html; charset=UTF-8' );
			$url = add_query_arg( 'carmilla_account', 'privacy', home_url( '/' ) );
			$logged_in = is_user_logged_in();
			$message = '';
			if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
				[ $code, $message ] = self::submit();
				status_header( $code );
			}
			?>
			<!doctype html>
			<html lang="fa" dir="rtl"><head><meta charset="utf-8">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<meta name="robots" content="noindex,nofollow">
			<title>حذف حساب و دریافت داده‌ها | <?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
			<style>body{font:1.1rem/2 sans-serif;max-width:40rem;margin:auto;padding:1rem}button,a{font:inherit;padding:.5rem;display:inline-block;margin:.25rem}h1{font-size:1.6rem}</style></head>
			<body><main>
			<h1>حذف حساب و دریافت داده‌ها در <?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
			<p>با حساب فروشگاه وارد شوید، نوع درخواست را انتخاب کنید و پیوندی را که به ایمیل حساب ارسال می‌شود تأیید کنید. نصب برنامه لازم نیست.</p>
			<p>پس از تأیید، مدیر فروشگاه درخواست را بررسی می‌کند. حذف حساب شامل حذف یا ناشناس‌سازی داده‌های وابسته است. سوابق مالی لازم برای حسابداری و سوابق مشمول نگهداری قانونی ممکن است طبق سیاست فروشگاه باقی بمانند. با حذف حساب، دسترسی شما به خریدها و دوره‌ها قطع می‌شود.</p>
			<?php if ( get_privacy_policy_url() ) : ?>
				<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">سیاست حریم خصوصی فروشگاه</a>
			<?php endif; ?>
			<?php if ( $message ) : ?>
				<p role="status"><?php echo esc_html( $message ); ?></p>
			<?php endif; ?>
			<?php if ( $logged_in ) : ?>
				<form method="post" action="<?php echo esc_url( $url ); ?>">
					<?php wp_nonce_field( 'carmilla_account_rights', 'rights_nonce', false ); ?>
					<button name="rights_action" value="export_personal_data">درخواست نسخه‌ای از داده‌هایم</button>
					<button name="rights_action" value="remove_personal_data">درخواست حذف حساب و داده‌هایم</button>
				</form>
			<?php else : ?>
				<a href="<?php echo esc_url( wp_login_url( $url ) ); ?>">ورود برای ثبت درخواست</a>
				<a href="<?php echo esc_url( wp_lostpassword_url( $url ) ); ?>">بازیابی دسترسی</a>
			<?php endif; ?>
			</main></body></html>
			<?php
			exit;
		}

		private static function submit(): array {
			if ( ! is_user_logged_in() ) {
				return [ 401, 'ابتدا وارد حساب شوید.' ];
			}
			if ( ! isset( $_POST['rights_nonce'] ) || ! is_string( $_POST['rights_nonce'] )
				|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rights_nonce'] ) ), 'carmilla_account_rights' ) ) {
				return [ 403, 'صفحه را دوباره باز کنید.' ];
			}
			$action = isset( $_POST['rights_action'] ) && is_string( $_POST['rights_action'] )
				? sanitize_key( wp_unslash( $_POST['rights_action'] ) ) : '';
			if ( ! in_array( $action, [ 'export_personal_data', 'remove_personal_data' ], true ) ) {
				return [ 400, 'نوع درخواست را انتخاب کنید.' ];
			}
			$email = wp_get_current_user()->user_email;
			$id = wp_create_user_request( $email, $action, [ 'carmilla_delete_account' => 'remove_personal_data' === $action ] );
			if ( is_wp_error( $id ) && 'duplicate_request' === $id->get_error_code() ) {
				return [ 409, 'درخواست قبلی در حال بررسی است. اگر ایمیل نرسیده از پشتیبانی ارسال مجدد بخواهید.' ];
			}
			if ( is_wp_error( $id ) || ! $id ) {
				return [ 400, 'درخواست ثبت نشد. ایمیل حساب را بررسی کنید.' ];
			}
			if ( true !== wp_send_user_request( $id ) ) {
				return [ 503, 'درخواست ثبت شد ولی ایمیل ارسال نشد. از پشتیبانی ارسال مجدد بخواهید.' ];
			}
			return [ 200, 'پیوند تأیید به ایمیل حساب ارسال شد. برای ادامه آن را باز کنید.' ];
		}
	}
}
