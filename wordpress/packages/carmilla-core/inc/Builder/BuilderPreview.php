<?php
namespace Carmilla\Core\Builder;

use Carmilla\Core\Entitlement\FeatureToggleService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\\BuilderPreview', false ) ) {
	final class BuilderPreview {
		public static function choices(): array {
			$features = FeatureToggleService::get_panel_state()['features'];
			return array_filter( $features, static function ( $row ) {
				return ! empty( $row['is_active'] ) && 'ACTIVE' === $row['badge'];
			} );
		}

		/** Local mock only. No billing or delivery entitlement is issued here. */
		public static function resolve( string $target, array $params ) {
			if ( ! BuilderPairingService::is_builder_target_allowed( $target ) ) {
				return new \WP_Error( 'BUILDER_TARGET_NOT_ENTITLED', 'این هدف ساخت مجاز نیست.', [ 'status' => 403 ] );
			}
			$features = array_key_exists( 'features', $params ) ? $params['features'] : [];
			$choices  = self::choices();
			if ( ! is_array( $features ) || array_values( $features ) !== $features ) {
				return new \WP_Error( 'INVALID_FEATURES', 'فهرست قابلیت‌ها معتبر نیست.', [ 'status' => 400 ] );
			}
			foreach ( $features as $feature ) {
				if ( ! is_string( $feature ) || ! isset( $choices[ $feature ] ) ) {
					return new \WP_Error( 'FEATURE_DENIED', 'این قابلیت در بستهٔ فعال شما موجود نیست.', [ 'status' => 403 ] );
				}
			}
			sort( $features, SORT_STRING );
			$channels = 'android' === $target ? [ 'direct', 'play' ] : [ $target ];
			$channel  = $params['channel'] ?? $channels[0];
			if ( ! in_array( $channel, $channels, true ) || count( array_unique( $features ) ) !== count( $features ) ) {
				return new \WP_Error( 'INVALID_SELECTION', 'کانال یا انتخاب قابلیت‌ها معتبر نیست.', [ 'status' => 400 ] );
			}
			$brand = get_option( 'carmilla_builder_brand', [] );
			return [
				'specVersion' => 1,
				'target'      => strtoupper( $target ),
				'channel'     => 'pwa' === $target ? 'web' : $channel,
				'features'    => $features,
				'origin'      => get_site_url(),
				'appName'     => $brand['appName'] ?? get_bloginfo( 'name' ),
				'bundleId'    => $brand['bundleId'] ?? 'com.carmilla.shop',
				'color'       => $brand['primaryColor'] ?? '#20305C',
				'mode'        => 'MOCK_ONLY',
				'cost'        => 0,
				'balance'     => null,
			];
		}

		public static function preview( array $input ): array {
			$spec = self::resolve( (string) ( $input['target'] ?? '' ), $input );
			if ( is_wp_error( $spec ) ) {
				return [ 'ok' => false, 'code' => $spec->get_error_code(), 'message' => $spec->get_error_message() ];
			}
			return [
				'ok'      => true,
				'code'    => 'PREVIEW',
				'message' => 'پیش‌نمایش آزمایشی با هزینهٔ صفر. ماندهٔ اعتبار در دسترس نیست.',
				'data'    => $spec,
			];
		}

		public static function fields( string $target, bool $allowed ): void {
			if ( ! $allowed ) {
				return;
			}
			if ( 'android' === $target ) {
				echo '<p><label>کانال انتشار <select name="channel"><option value="direct">مستقیم</option><option value="play">Google Play</option></select></label></p>';
			}
			echo '<fieldset><legend>قابلیت‌های فعال</legend>';
			foreach ( self::choices() as $id => $item ) {
				echo '<label><input type="checkbox" name="features[]" value="' . esc_attr( $id ) . '"> ' . esc_html( $item['title'] ) . '</label><br>';
			}
			echo '</fieldset><p><button class="button" name="builder_op" value="preview">پیش‌نمایش مشخصات و هزینه</button></p>';
		}
	}
}
