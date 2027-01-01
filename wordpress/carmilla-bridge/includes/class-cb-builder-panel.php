<?php
/**
 * Carmilla Bridge Independent App Builder Panel (Plugin-only & Co-install).
 *
 * Exposes the shared App Builder pairing, brand, target entitlement, job
 * lifecycle, and mock artifact view from Carmilla Bridge on any third-party
 * WordPress theme without requiring Carmilla Theme. In co-install mode,
 * shares the exact same siteId, brand, pairing, and job queue without
 * duplicating jobs or quota.
 *
 * Part of Task P04-WPPLUGIN-CODE-047.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Carmilla\Core\Builder\BuilderJobService;
use Carmilla\Core\Builder\BuilderPreview;
use Carmilla\Core\Builder\BuilderPairingService;

class Carmilla_Bridge_Builder_Panel {

	public static function init(): void {
		add_action( 'admin_menu', [ self::class, 'register_admin_page' ], 26 );
	}

	public static function register_admin_page(): void {
		// In co-install mode, Theme already registers carmilla-theme-builder;
		// register Plugin panel only when Carmilla Theme's panel is absent so
		// admins never see duplicate App Builder entries for the same project.
		if ( function_exists( 'carmilla_render_theme_builder_panel' ) ) {
			return;
		}

		add_submenu_page(
			'carmilla-settings',
			__( 'اپ‌ساز مستقل افزونه', 'carmilla-bridge' ),
			__( 'اپ‌ساز (افزونه)', 'carmilla-bridge' ),
			'manage_options',
			'carmilla-plugin-builder',
			[ self::class, 'render_panel' ]
		);
	}

	/**
	 * Executes a Plugin App Builder action (also callable directly by behavioral tests).
	 *
	 * @param array<string, mixed> $input
	 * @return array{ok: bool, code: string, message: string, data?: mixed}
	 */
	public static function handle_action( array $input ): array {
		if ( ! class_exists( BuilderPairingService::class ) || ! class_exists( BuilderJobService::class ) ) {
			return [
				'ok'      => false,
				'code'    => 'KERNEL_UNAVAILABLE',
				'message' => 'سرویس‌های هسته اپ‌ساز در دسترس نیستند.',
			];
		}

		if ( ! BuilderPairingService::can_manage_builder() ) {
			return [
				'ok'      => false,
				'code'    => 'FORBIDDEN',
				'message' => 'شما مجوز مدیریت اپ‌ساز را ندارید.',
			];
		}

		$op = sanitize_key( (string) ( $input['builder_op'] ?? '' ) );

		switch ( $op ) {
			case 'save_brand':
				$brand = [
					'appName'      => sanitize_text_field( (string) ( $input['appName'] ?? '' ) ),
					'bundleId'     => sanitize_text_field( (string) ( $input['bundleId'] ?? '' ) ),
					'primaryColor' => sanitize_hex_color( (string) ( $input['primaryColor'] ?? '#20305C' ) ) ?: '#20305C',
				];
				update_option( 'carmilla_builder_brand', $brand, false );
				return [ 'ok' => true, 'code' => 'BRAND_SAVED', 'message' => 'تنظیمات برند اپ‌ساز ذخیره شد.', 'data' => $brand ];

			case 'pair':
				$res = BuilderPairingService::pair_with_runner( [
					'runnerOrigin' => (string) ( $input['runnerOrigin'] ?? 'fake://runner.local' ),
				] );
				return self::map_result( $res, 'PAIRED', 'اتصال آزمایشی با runner برقرار شد.' );

			case 'rotate':
				$res = BuilderPairingService::rotate_pairing_token();
				return self::map_result( $res, 'ROTATED', 'توکن اتصال چرخش یافت.' );

			case 'revoke':
				$res = BuilderPairingService::revoke_pairing();
				return self::map_result( $res, 'REVOKED', 'اتصال اپ‌ساز لغو شد.' );

			case 'preview':
				return BuilderPreview::preview( $input );

			case 'submit_job':
				$res = BuilderJobService::submit_job( [
					'target'         => (string) ( $input['target'] ?? '' ),
					'idempotencyKey' => (string) ( $input['idempotencyKey'] ?? '' ),
					'features'       => array_key_exists( 'features', $input ) ? $input['features'] : [],
					'channel'        => $input['channel'] ?? null,
					'sourcePanel'    => 'plugin-panel',
				] );
				return self::map_result( $res, 'JOB_SUBMITTED', 'درخواست ساخت آزمایشی ثبت شد.' );

			case 'cancel_job':
				$res = BuilderJobService::cancel_job( sanitize_text_field( (string) ( $input['jobId'] ?? '' ) ) );
				return self::map_result( $res, 'JOB_CANCELLED', 'درخواست ساخت لغو شد.' );

			case 'retry_job':
				$res = BuilderJobService::retry_job( sanitize_text_field( (string) ( $input['jobId'] ?? '' ) ) );
				return self::map_result( $res, 'JOB_RETRIED', 'درخواست ساخت مجدداً در صف قرار گرفت.' );

			case 'mock_complete':
				$res = BuilderJobService::mock_complete_job( sanitize_text_field( (string) ( $input['jobId'] ?? '' ) ), [
					'outcome' => (string) ( $input['outcome'] ?? 'SUCCEEDED' ),
				] );
				return self::map_result( $res, 'JOB_MOCK_COMPLETED', 'وضعیت آزمایشی job به‌روزرسانی شد.' );

			default:
				return [ 'ok' => false, 'code' => 'UNKNOWN_OP', 'message' => 'عملیات نامعتبر است.' ];
		}
	}

	/**
	 * @param mixed $res
	 * @return array{ok: bool, code: string, message: string, data?: mixed}
	 */
	private static function map_result( $res, string $ok_code, string $ok_message ): array {
		if ( is_wp_error( $res ) ) {
			return [
				'ok'      => false,
				'code'    => (string) $res->get_error_code(),
				'message' => (string) $res->get_error_message(),
			];
		}
		return [
			'ok'      => true,
			'code'    => $ok_code,
			'message' => $ok_message,
			'data'    => $res,
		];
	}

	public static function render_panel(): void {
		if ( ! class_exists( BuilderPairingService::class ) || ! BuilderPairingService::can_manage_builder() ) {
			wp_die( esc_html__( 'دسترسی غیرمجاز.', 'carmilla-bridge' ), 403 );
		}

		$notice         = null;
		$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( 'POST' === $request_method && isset( $_POST['carmilla_plugin_builder_nonce'] ) ) {
			check_admin_referer( 'carmilla_plugin_builder_action', 'carmilla_plugin_builder_nonce' );
			$notice = self::handle_action( wp_unslash( $_POST ) );
		}

		$identity = BuilderPairingService::get_site_identity();
		$brand    = get_option( 'carmilla_builder_brand', [
			'appName'      => get_bloginfo( 'name' ),
			'bundleId'     => 'com.carmilla.shop',
			'primaryColor' => '#20305C',
		] );
		$jobs     = class_exists( BuilderJobService::class ) ? BuilderJobService::list_jobs() : [];
		if ( is_wp_error( $jobs ) ) {
			$jobs = [];
		}

		echo '<div class="wrap" dir="rtl">';
		echo '<h1>' . esc_html__( 'اپ‌ساز مستقل افزونه کارمیلا (Plugin App Builder)', 'carmilla-bridge' ) . '</h1>';
		echo '<div class="notice notice-info"><p>' . esc_html__( 'این پنل روی هر قالب استاندارد وردپرس و بدون نیاز به پوسته کارمیلا اجرا می‌شود. خروجی‌های فعلی آزمایشی (Mock) هستند و آماده انتشار تجاری نیستند.', 'carmilla-bridge' ) . '</p></div>';

		if ( is_array( $notice ) ) {
			$cls = ! empty( $notice['ok'] ) ? 'notice-success' : 'notice-error';
			echo '<div class="notice ' . esc_attr( $cls ) . '"><p><strong>' . esc_html( $notice['code'] ) . ':</strong> ' . esc_html( $notice['message'] ) . '</p></div>';
		}

		echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px;margin:12px 0">';
		echo '<h2>' . esc_html__( 'هویت سایت و اتصال Runner', 'carmilla-bridge' ) . '</h2>';
		echo '<p><strong>Site ID:</strong> <code>' . esc_html( (string) $identity['siteId'] ) . '</code> | <strong>Host Mode:</strong> <code>' . esc_html( (string) $identity['hostMode'] ) . '</code> | <strong>Pairing:</strong> <code>' . esc_html( (string) $identity['pairingStatus'] ) . '</code></p>';
		echo '<form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">';
		wp_nonce_field( 'carmilla_plugin_builder_action', 'carmilla_plugin_builder_nonce' );
		echo '<input type="text" name="runnerOrigin" value="' . esc_attr( (string) ( $identity['pairedOrigin'] ?: 'fake://runner.local' ) ) . '" class="regular-text" />';
		echo '<button type="submit" name="builder_op" value="pair" class="button button-primary">' . esc_html__( 'اتصال به Runner آزمایشی', 'carmilla-bridge' ) . '</button>';
		echo '<button type="submit" name="builder_op" value="rotate" class="button">' . esc_html__( 'چرخش توکن', 'carmilla-bridge' ) . '</button>';
		echo '<button type="submit" name="builder_op" value="revoke" class="button">' . esc_html__( 'لغو اتصال', 'carmilla-bridge' ) . '</button>';
		echo '</form></div>';

		echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px;margin:12px 0">';
		echo '<h2>' . esc_html__( 'برند اپلیکیشن', 'carmilla-bridge' ) . '</h2>';
		echo '<form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">';
		wp_nonce_field( 'carmilla_plugin_builder_action', 'carmilla_plugin_builder_nonce' );
		echo '<input type="text" name="appName" value="' . esc_attr( (string) ( $brand['appName'] ?? '' ) ) . '" placeholder="نام اپ" />';
		echo '<input type="text" name="bundleId" value="' . esc_attr( (string) ( $brand['bundleId'] ?? '' ) ) . '" placeholder="com.example.app" />';
		echo '<input type="text" name="primaryColor" value="' . esc_attr( (string) ( $brand['primaryColor'] ?? '#20305C' ) ) . '" placeholder="#20305C" />';
		echo '<button type="submit" name="builder_op" value="save_brand" class="button">' . esc_html__( 'ذخیره برند', 'carmilla-bridge' ) . '</button>';
		echo '</form></div>';

		echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px;margin:12px 0">';
		echo '<h2>' . esc_html__( 'هدف‌های ساخت (مطابق مجوز خرید و مانیفست)', 'carmilla-bridge' ) . '</h2>';
		echo '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px">';
		echo '<p>این درخواست فقط آزمایشی است. تحویل iOS و Desktop غیرفعال است. وب مستقل به مجوز جداگانهٔ پروژه نیاز دارد.</p>';
		if ( 'PREVIEW' === ( $notice['code'] ?? '' ) ) {
			echo '<pre dir="ltr">' . esc_html( wp_json_encode( $notice['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '</pre>';
		}
		foreach ( [ 'android', 'ios', 'pwa', 'desktop' ] as $target ) {
			$allowed = BuilderPairingService::is_builder_target_allowed( $target );
			echo '<div style="border:1px solid #dcdcde;border-radius:6px;padding:12px">';
			echo '<strong>' . esc_html( strtoupper( $target ) ) . '</strong><br/>';
			echo '<span>' . ( $allowed ? 'فعال و مجاز' : 'خریداری یا فعال نشده' ) . '</span>';
			echo '<form method="post" style="margin-top:8px">';
			wp_nonce_field( 'carmilla_plugin_builder_action', 'carmilla_plugin_builder_nonce' );
			echo '<input type="hidden" name="target" value="' . esc_attr( $target ) . '" />';
			BuilderPreview::fields( $target, $allowed );
			echo '<button type="submit" name="builder_op" value="submit_job" class="button button-primary" ' . disabled( ! $allowed, true, false ) . '>' . esc_html__( 'درخواست ساخت آزمایشی', 'carmilla-bridge' ) . '</button>';
			echo '</form></div>';
		}
		echo '</div></div>';

		echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px;margin:12px 0">';
		echo '<h2>' . esc_html__( 'صف درخواست‌های ساخت آزمایشی', 'carmilla-bridge' ) . '</h2>';
		if ( empty( $jobs ) ) {
			echo '<p>' . esc_html__( 'هنوز درخواستی ثبت نشده است.', 'carmilla-bridge' ) . '</p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>Job ID</th><th>Target</th><th>Status</th><th>Attempt</th><th>Mode</th><th>Actions</th></tr></thead><tbody>';
			foreach ( $jobs as $job ) {
				echo '<tr>';
				echo '<td><code>' . esc_html( (string) $job['jobId'] ) . '</code></td>';
				echo '<td>' . esc_html( (string) $job['target'] ) . '</td>';
				echo '<td><strong>' . esc_html( (string) $job['status'] ) . '</strong></td>';
				echo '<td>' . esc_html( (string) $job['attempt'] ) . '</td>';
				echo '<td>' . esc_html( (string) ( $job['executionMode'] ?? 'MOCK_RUNNER' ) ) . '</td>';
				echo '<td><form method="post" style="display:inline-flex;gap:6px">';
				wp_nonce_field( 'carmilla_plugin_builder_action', 'carmilla_plugin_builder_nonce' );
				echo '<input type="hidden" name="jobId" value="' . esc_attr( (string) $job['jobId'] ) . '" />';
				echo '<button type="submit" name="builder_op" value="mock_complete" class="button button-small">تکمیل Mock</button>';
				echo '<button type="submit" name="builder_op" value="cancel_job" class="button button-small">لغو</button>';
				echo '<button type="submit" name="builder_op" value="retry_job" class="button button-small">تلاش مجدد</button>';
				echo '</form></td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div></div>';
	}
}

if ( ! class_exists( 'CB_Builder_Panel', false ) ) { class_alias( 'Carmilla_Bridge_Builder_Panel', 'CB_Builder_Panel' ); }
