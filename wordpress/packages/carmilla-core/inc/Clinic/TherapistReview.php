<?php
namespace Carmilla\Core\Clinic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\TherapistReview', false ) ) {
	final class TherapistReview {
		private const REFERENCE = '_carmilla_review_reference';
		private const AUDIT     = '_carmilla_profile_transitions';

		public static function init(): void {
			add_filter( 'register_post_type_args', [ self::class, 'restrict_editor' ], 100, 2 );
			add_action( 'transition_post_status', [ self::class, 'record' ], 10, 3 );
			add_action( 'add_meta_boxes_cb_therapist', [ self::class, 'panel' ] );
			add_action( 'save_post_cb_therapist', [ self::class, 'save' ] );
		}

		public static function restrict_editor( array $args, string $type ): array {
			if ( 'cb_therapist' !== $type ) {
				return $args;
			}
			// Use only the canonical public DTO. The native editor is for site reviewers.
			$args['show_in_rest'] = false;
			$args['map_meta_cap'] = true;
			$args['supports']     = [ 'title', 'editor', 'thumbnail', 'excerpt' ];
			$args['capabilities'] = array_fill_keys(
				[ 'create_posts', 'edit_posts', 'edit_others_posts', 'edit_published_posts',
					'edit_private_posts', 'publish_posts', 'read_private_posts', 'delete_posts',
					'delete_private_posts', 'delete_published_posts', 'delete_others_posts' ],
				'manage_options'
			);
			return $args;
		}

		public static function record( string $next, string $previous, \WP_Post $post ): void {
			if ( 'cb_therapist' !== $post->post_type || $previous === $next || 'auto-draft' === $next ) {
				return;
			}
			add_post_meta( $post->ID, self::AUDIT, [
				'from' => $previous, 'to' => $next, 'actor' => get_current_user_id(), 'utc' => gmdate( 'c' ),
			] );
		}

		public static function panel(): void {
			if ( current_user_can( 'manage_options' ) && TherapistCatalogService::is_enabled() ) {
				add_meta_box( 'carmilla-review', 'بررسی پروفایل مشاور', [ self::class, 'render' ], 'cb_therapist', 'side' );
			}
		}

		public static function render( \WP_Post $post ): void {
			if ( ! current_user_can( 'manage_options' ) || ! TherapistCatalogService::is_enabled() ) {
				return;
			}
			wp_nonce_field( 'carmilla_review_' . $post->ID, 'carmilla_review_nonce' );
			echo '<p>معرفی و تصویر عمومی‌اند. مدارک را در سامانه خصوصی مرکز بررسی کنید. پس از تأیید، انتشار را بزنید. برای لغو انتشار، وضعیت را به پیش‌نویس تغییر دهید.</p>';
			echo '<label>کد پیگیری داخلی، بدون نام یا نشانی فایل<input name="carmilla_review_ref" pattern="[A-Za-z0-9_\\-]{1,48}" maxlength="48" value="' . esc_attr( get_post_meta( $post->ID, self::REFERENCE, true ) ) . '"></label>';
			foreach ( array_slice( get_post_meta( $post->ID, self::AUDIT ), -10 ) as $event ) {
				echo '<p dir="ltr">' . esc_html( sprintf( '%s → %s · #%d · %s', $event['from'], $event['to'], $event['actor'], $event['utc'] ) ) . '</p>';
			}
		}

		public static function save( int $id ): void {
			if ( ! isset( $_POST['carmilla_review_nonce'], $_POST['carmilla_review_ref'] )
				|| ! current_user_can( 'manage_options' ) || ! TherapistCatalogService::is_enabled()
				|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['carmilla_review_nonce'] ) ), 'carmilla_review_' . $id ) ) {
				return;
			}
			$ref = sanitize_text_field( wp_unslash( $_POST['carmilla_review_ref'] ) );
			if ( '' === $ref ) {
				delete_post_meta( $id, self::REFERENCE );
			} elseif ( preg_match( '/^[a-zA-Z0-9_-]{1,48}$/D', $ref ) ) {
				update_post_meta( $id, self::REFERENCE, $ref );
			}
		}
	}

	TherapistReview::init();
}
