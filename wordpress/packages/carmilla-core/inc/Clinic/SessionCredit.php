<?php
namespace Carmilla\Core\Clinic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\SessionCredit', false ) ) {
	/** A dedicated single-product order is consumed only when a booking commits. */
	final class SessionCredit {
		public static function required( int $tid ): bool {
			return '' !== trim( (string) get_post_meta( $tid, 'cb_product_slug', true ) )
				|| (bool) get_post_meta( $tid, 'cb_is_paid', true );
		}

		public static function linked_id( $order ): int {
			$saved = (int) $order->get_meta( '_carmilla_appointment_id' );
			$used = (int) get_option( '_carmilla_session_used_' . $order->get_id(), 0 );
			return $used && $saved && $used !== $saved ? -1 : ( $used ?: $saved );
		}

		public static function available( int $tid, int $user, bool $first = false ): array {
			if ( $user < 1 || ! function_exists( 'wc_get_orders' ) || ! AppointmentBookingService::is_enabled() ) {
				return [];
			}
			$slug = (string) get_post_meta( $tid, 'cb_product_slug', true );
			$product = '' !== $slug ? get_page_by_path( $slug, OBJECT, 'product' ) : null;
			if ( ! $product || 'publish' !== $product->post_status ) {
				return [];
			}
			$eligible = [];
			$page = 1;
			do {
				$orders = wc_get_orders( [
					'type' => 'shop_order', 'customer_id' => $user, 'status' => wc_get_is_paid_statuses(),
					'limit' => 30, 'page' => $page++, 'paginate' => true, 'orderby' => 'ID', 'order' => 'DESC',
				] );
				foreach ( $orders->orders as $order ) {
					if ( (int) $order->get_customer_id() !== $user || ! $order->is_paid() || ! $order->get_date_paid()
						|| (float) $order->get_total() <= 0 || self::linked_id( $order ) || $order->get_total_refunded() > 0 ) {
						continue;
					}
					$items = array_values( $order->get_items() );
					if ( 1 === count( $items ) && 1 === (int) $items[0]->get_quantity()
						&& (int) $items[0]->get_product_id() === $product->ID ) {
						$eligible[ $order->get_id() ] = $product->ID;
						if ( $first ) {
							return $eligible;
						}
					}
				}
			} while ( $page <= $orders->max_num_pages );
			return $eligible;
		}

		/** Run inside the InnoDB booking transaction. A unique option name also covers HPOS orders. */
		public static function claim( int $id, array $credit ): bool {
			global $wpdb;
			$oid = (int) array_key_first( $credit );
			$engine = $wpdb->get_var( $wpdb->prepare(
				'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $wpdb->options
			) );
			if ( 'innodb' !== strtolower( (string) $engine ) ) {
				throw new \RuntimeException( 'credit_store' );
			}
			$key = '_carmilla_session_used_' . $oid;
			$ok = $wpdb->query( $wpdb->prepare(
				"INSERT IGNORE INTO %i (option_name,option_value,autoload) VALUES (%s,%d,'no')",
				$wpdb->options, $key, $id
			) );
			if ( 0 === $ok && ! $wpdb->last_error ) {
				return false;
			}
			if ( 1 !== $ok || ! add_post_meta( $id, '_carmilla_clinic_order', $oid, true )
				|| ! add_post_meta( $id, '_carmilla_session_product', $credit[ $oid ], true )
				|| ! add_post_meta( $id, '_carmilla_refund_state', 'OPEN', true ) ) {
				throw new \RuntimeException( 'credit_link' );
			}
			return true;
		}

		public static function valid( int $id ): bool {
			$tid = (int) get_post_meta( $id, 'cb_therapist_id', true );
			if ( ! self::required( $tid ) && ! metadata_exists( 'post', $id, '_carmilla_clinic_order' ) ) {
				return true;
			}
			$order = SessionRefund::order( $id );
			return $order && $order->is_paid() && 0.0 === (float) $order->get_total_refunded();
		}
	}
}
