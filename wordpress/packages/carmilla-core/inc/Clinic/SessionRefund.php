<?php
namespace Carmilla\Core\Clinic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\SessionRefund', false ) ) {
	/** Reconcile the ledger of one dedicated WooCommerce order. Never initiate money movement. */
	final class SessionRefund {
		public static function order( int $id ) {
			if ( ! function_exists( 'wc_get_order' ) || 'cb_appointment' !== get_post_type( $id ) ) {
				return false;
			}
			$order_id = (int) get_post_meta( $id, '_carmilla_clinic_order', true );
			$product = (int) get_post_meta( $id, '_carmilla_session_product', true );
			$user = (int) get_post_meta( $id, 'cb_user_id', true );
			if ( min( $order_id, $product, $user ) < 1 ) {
				return false;
			}
			$order = wc_get_order( $order_id );
			if ( ! $order instanceof \WC_Order || (int) $order->get_meta( '_carmilla_appointment_id' ) !== $id
				|| (int) $order->get_customer_id() !== $user || ! $order->get_date_paid()
				|| ( ! $order->is_paid() && ! $order->has_status( 'refunded' ) ) || (float) $order->get_total() <= 0 ) {
				return false;
			}
			$items = array_values( $order->get_items() );
			if ( 1 !== count( $items ) || 1 !== (int) $items[0]->get_quantity() || $product !== (int) $items[0]->get_product_id() ) {
				return false;
			}
			return $order;
		}

		public static function summary( int $id ): array {
			$order = self::order( $id );
			if ( ! $order ) {
				return [ 'amountPaid' => 0, 'refundStatus' => 'UNVERIFIED' ];
			}
			$gross = wc_add_number_precision( $order->get_total() );
			$refunded = wc_add_number_precision( $order->get_total_refunded() );
			$state = in_array( get_post_meta( $id, 'cb_status', true ), [ 'CANCELLED', 'NO_SHOW' ], true ) ? 'REVIEW' : 'NONE';
			if ( $refunded > 0 ) {
				$state = $refunded >= $gross ? 'REFUNDED' : 'PARTIAL';
			}
			return [
				'amountPaid' => wc_remove_number_precision( max( 0, $gross - $refunded ) ),
				'currency' => $order->get_currency(),
				'refundStatus' => $state,
			];
		}

		public static function record( int $order_id, int $refund_id ): bool {
			$refund = wc_get_order( $refund_id );
			if ( ! $refund instanceof \WC_Order_Refund || (int) $refund->get_parent_id() !== $order_id ) {
				return false;
			}
			$order = wc_get_order( $order_id );
			if ( ! $order instanceof \WC_Order ) {
				return false;
			}
			$id = (int) $order->get_meta( '_carmilla_appointment_id' );
			if ( $id <= 0 || $order_id !== (int) get_post_meta( $id, '_carmilla_clinic_order', true ) ) {
				return false;
			}
			$next = self::summary( $id )['refundStatus'];
			$old = get_post_meta( $id, '_carmilla_refund_state', true );
			if ( ! in_array( $old, [ 'OPEN', 'PARTIAL' ], true ) || ! in_array( $next, [ 'PARTIAL', 'REFUNDED' ], true ) || $next === $old ) {
				return false;
			}
			return (bool) update_post_meta( $id, '_carmilla_refund_state', $next, $old );
		}
	}

	if ( function_exists( 'add_action' ) ) {
		add_action( 'woocommerce_order_refunded', [ SessionRefund::class, 'record' ], 10, 2 );
	}
}
