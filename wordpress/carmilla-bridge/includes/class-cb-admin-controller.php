<?php
/**
 * Admin (shop) endpoints — dashboard stats, order management, categories,
 * discounts (WooCommerce coupons), wallet admin, course-requests and
 * return-requests moderation. All require an admin/shop-manager Bearer token.
 *
 *   GET   api/admin/stats
 *   GET   api/admin/orders ; GET api/admin/orders/{id} ; PATCH api/admin/orders/{id}/status
 *   GET/POST api/admin/categories ; PATCH/DELETE api/admin/categories/{id}
 *   GET/POST api/admin/discounts ; PATCH/DELETE api/admin/discounts/{id}
 *   GET api/admin/wallet/users/search ; POST api/admin/wallet/adjust
 *   GET api/admin/wallet/withdrawals ; POST api/admin/wallet/withdrawals/{id}/process
 *   GET api/admin/course-requests ; DELETE api/admin/course-requests/{id}
 *   GET api/admin/return-requests ; PATCH api/admin/return-requests/{id}
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Carmilla_Bridge_Admin_Controller {

	public function register_routes(): void {
		$ns    = CB_REST_NAMESPACE;
		$admin = array( 'CB_Plugin', 'require_admin' );

		register_rest_route( $ns, '/api/admin/stats', array( 'methods' => 'GET', 'callback' => array( $this, 'stats' ), 'permission_callback' => $admin ) );

		register_rest_route( $ns, '/api/admin/orders', array( 'methods' => 'GET', 'callback' => array( $this, 'orders' ), 'permission_callback' => $admin ) );
		register_rest_route( $ns, '/api/admin/orders/(?P<id>\d+)', array( 'methods' => 'GET', 'callback' => array( $this, 'order_detail' ), 'permission_callback' => $admin ) );
		register_rest_route( $ns, '/api/admin/orders/(?P<id>\d+)/status', array( 'methods' => array( 'PATCH', 'POST' ), 'callback' => array( $this, 'update_order_status' ), 'permission_callback' => $admin ) );

		register_rest_route( $ns, '/api/admin/categories', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_categories' ), 'permission_callback' => $admin ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_category' ), 'permission_callback' => $admin ),
		) );
		register_rest_route( $ns, '/api/admin/categories/(?P<id>\d+)', array(
			array( 'methods' => 'PATCH', 'callback' => array( $this, 'update_category' ), 'permission_callback' => $admin ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_category' ), 'permission_callback' => $admin ),
		) );

		register_rest_route( $ns, '/api/admin/discounts', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_discounts' ), 'permission_callback' => $admin ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_discount' ), 'permission_callback' => $admin ),
		) );
		register_rest_route( $ns, '/api/admin/discounts/(?P<id>\d+)', array(
			array( 'methods' => array( 'PUT', 'PATCH' ), 'callback' => array( $this, 'update_discount' ), 'permission_callback' => $admin ),
			array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_discount' ), 'permission_callback' => $admin ),
		) );



		register_rest_route( $ns, '/api/admin/course-requests', array( 'methods' => 'GET', 'callback' => array( $this, 'course_requests' ), 'permission_callback' => $admin ) );
		register_rest_route( $ns, '/api/admin/course-requests/(?P<id>\d+)', array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_course_request' ), 'permission_callback' => $admin ) );

		register_rest_route( $ns, '/api/admin/return-requests', array( 'methods' => 'GET', 'callback' => array( $this, 'return_requests' ), 'permission_callback' => $admin ) );
		register_rest_route( $ns, '/api/admin/return-requests/(?P<id>\d+)', array( 'methods' => 'PATCH', 'callback' => array( $this, 'update_return' ), 'permission_callback' => $admin ) );

		register_rest_route( $ns, '/api/admin/reviews', array( 'methods' => 'GET', 'callback' => array( $this, 'reviews' ), 'permission_callback' => $admin ) );
		register_rest_route( $ns, '/api/admin/questions', array( 'methods' => 'GET', 'callback' => array( $this, 'questions' ), 'permission_callback' => $admin ) );
	}

	// ---- reviews / questions moderation ------------------------------------

	private function interactions( string $type, WP_REST_Request $request ): WP_REST_Response {
		$page = max( 0, (int) $request->get_param( 'page' ) );
		$size = max( 1, (int) ( $request->get_param( 'size' ) ?: 20 ) );
		$args = array( 'type' => $type, 'status' => 'approve', 'number' => $size, 'offset' => $page * $size, 'orderby' => 'comment_date_gmt', 'order' => 'DESC' );
		if ( $request->get_param( 'productId' ) ) {
			$args['post_id'] = (int) $request->get_param( 'productId' );
		}
		$total = (int) get_comments( array_merge( $args, array( 'count' => true, 'number' => 0, 'offset' => 0 ) ) );
		$week  = time() - 7 * DAY_IN_SECONDS;
		$items = array();
		foreach ( get_comments( $args ) as $c ) {
			$items[] = array(
				'id'           => (int) $c->comment_ID,
				'productId'    => (int) $c->comment_post_ID,
				'productTitle' => get_the_title( $c->comment_post_ID ),
				'userId'       => (int) $c->user_id,
				'userName'     => $c->comment_author ?: 'کاربر',
				'content'      => $c->comment_content,
				'rating'       => ( $r = get_comment_meta( $c->comment_ID, 'rating', true ) ) !== '' ? (int) $r : null,
				'isNew'        => strtotime( $c->comment_date_gmt ) >= $week,
				'createdAt'    => carmilla_bridge_iso( $c->comment_date_gmt ),
			);
		}
		return carmilla_bridge_response( carmilla_bridge_page( $items, $page, $size, $total, (int) ceil( $total / $size ) ) );
	}

	public function reviews( WP_REST_Request $request ): WP_REST_Response {
		return $this->interactions( 'review', $request );
	}

	public function questions( WP_REST_Request $request ): WP_REST_Response {
		return $this->interactions( 'cb_qna', $request );
	}

	// ---- stats --------------------------------------------------------------

	public function stats(): WP_REST_Response {
		$revenue = 0.0;
		$total_orders = 0;
		$sales_today  = 0.0;
		$orders_today = 0;
		$weekly       = array();
		$low_stock    = 0;

		if ( carmilla_bridge_woo_active() ) {
			$orders = wc_get_orders( array( 'limit' => -1, 'status' => array( 'processing', 'completed', 'on-hold' ) ) );
			$today  = gmdate( 'Y-m-d' );
			$buckets = array();
			for ( $i = 6; $i >= 0; $i-- ) {
				$buckets[ gmdate( 'Y-m-d', strtotime( "-$i days" ) ) ] = 0.0;
			}
			foreach ( $orders as $o ) {
				$total   = (float) $o->get_total();
				$revenue += $total;
				$total_orders++;
				$d = $o->get_date_created() ? $o->get_date_created()->date( 'Y-m-d' ) : $today;
				if ( isset( $buckets[ $d ] ) ) {
					$buckets[ $d ] += $total;
				}
				if ( $d === $today ) {
					$sales_today += $total;
					$orders_today++;
				}
			}
			foreach ( $buckets as $date => $sum ) {
				$weekly[] = array( 'date' => $date, 'total' => $sum );
			}
			$low = wc_get_products( array( 'limit' => -1, 'stock_status' => 'instock', 'return' => 'ids' ) );
			foreach ( $low as $pid ) {
				$p = wc_get_product( $pid );
				if ( $p && $p->get_manage_stock() && (int) $p->get_stock_quantity() <= 5 ) {
					$low_stock++;
				}
			}
		}

		return carmilla_bridge_response( array(
			'totalRevenue'   => $revenue,
			'totalOrders'    => $total_orders,
			'totalProducts'  => (int) wp_count_posts( 'product' )->publish,
			'totalCustomers' => (int) count_users()['total_users'],
			'weeklySales'    => $weekly,
			'verticalCounts' => array(
				'courses'    => (int) wp_count_posts( 'cb_course' )->publish,
				'therapists' => (int) wp_count_posts( 'cb_therapist' )->publish,
				'psychTests' => (int) wp_count_posts( 'cb_psychtest' )->publish,
			),
			'newOrdersToday'     => $orders_today,
			'ordersTrendPercent' => 0,
			'salesToday'         => $sales_today,
			'salesTrendPercent'  => 0,
			'lowStockCount'      => $low_stock,
		) );
	}

	// ---- orders -------------------------------------------------------------

	public function orders( WP_REST_Request $request ): WP_REST_Response {
		if ( ! carmilla_bridge_woo_active() ) {
			return carmilla_bridge_response( carmilla_bridge_page( array(), 0, 20, 0, 0 ) );
		}
		$page   = max( 0, (int) $request->get_param( 'page' ) );
		$size   = max( 1, (int) ( $request->get_param( 'size' ) ?: 20 ) );
		$status = $request->get_param( 'status' );
		$args   = array( 'limit' => $size, 'paged' => $page + 1, 'orderby' => 'date', 'order' => 'DESC', 'paginate' => true );
		if ( $status ) {
			$args['status'] = strtolower( carmilla_bridge_app_status_to_wc( (string) $status ) );
		}
		if ( $request->get_param( 'userId' ) ) {
			$args['customer_id'] = (int) $request->get_param( 'userId' );
		}
		$result = wc_get_orders( $args );
		$items  = array();
		foreach ( $result->orders as $o ) {
			$items[] = $this->order_summary( $o );
		}
		return carmilla_bridge_response( carmilla_bridge_page( $items, $page, $size, (int) $result->total, (int) $result->max_num_pages ) );
	}

	private function order_summary( WC_Order $o ): array {
		$user = $o->get_user();
		return array(
			'id'         => (int) $o->get_id(),
			'userId'     => (int) $o->get_customer_id(),
			'userEmail'  => $user ? $user->user_email : $o->get_billing_email(),
			'status'     => carmilla_bridge_effective_order_status( $o ),
			'totalPrice' => (float) $o->get_total(),
			'createdAt'  => $o->get_date_created() ? $o->get_date_created()->date( 'c' ) : null,
		);
	}

	public function order_detail( WP_REST_Request $request ): WP_REST_Response {
		$o = carmilla_bridge_woo_active() ? wc_get_order( (int) $request['id'] ) : null;
		if ( ! $o ) {
			return carmilla_bridge_error( 'سفارش یافت نشد', 404, 'NOT_FOUND', 'api/admin/orders' );
		}
		$items = array();
		foreach ( $o->get_items() as $item ) {
			$qty     = max( 1, (int) $item->get_quantity() );
			$options = array();
			foreach ( $item->get_meta_data() as $meta ) {
				$data = $meta->get_data();
				if ( ! empty( $data['key'] ) && strpos( $data['key'], '_' ) !== 0 ) {
					$options[ wc_attribute_label( $data['key'] ) ] = is_scalar( $data['value'] ) ? (string) $data['value'] : '';
				}
			}
			$items[] = array(
				'id'                => (int) $item->get_id(),
				'variantId'         => (int) ( $item->get_variation_id() ?: $item->get_product_id() ),
				'qty'               => $qty,
				'unitPriceSnapshot' => (float) ( $item->get_subtotal() / $qty ),
				'titleSnapshot'     => $item->get_name(),
				'optionsSnapshot'   => (object) $options,
			);
		}
		$user = $o->get_user();
		return carmilla_bridge_response( array(
			'id'            => (int) $o->get_id(),
			'userId'        => (int) $o->get_customer_id(),
			'userEmail'     => $user ? $user->user_email : $o->get_billing_email(),
			'status'        => carmilla_bridge_effective_order_status( $o ),
			'subtotalPrice' => (float) $o->get_subtotal(),
			'shippingPrice' => (float) $o->get_shipping_total(),
			'totalPrice'    => (float) $o->get_total(),
			'createdAt'     => $o->get_date_created() ? $o->get_date_created()->date( 'c' ) : null,
			'updatedAt'     => $o->get_date_modified() ? $o->get_date_modified()->date( 'c' ) : null,
			'addressSnapshot' => array(
				'receiverName'  => $o->get_billing_first_name(),
				'receiverPhone' => $o->get_billing_phone(),
				'country'       => $o->get_billing_country() ?: 'IR',
				'province'      => $o->get_billing_state(),
				'city'          => $o->get_billing_city(),
				'addressLine1'  => $o->get_billing_address_1(),
				'addressLine2'  => $o->get_billing_address_2() ?: null,
				'postalCode'    => $o->get_billing_postcode() ?: null,
			),
			'items'             => $items,
		) );
	}

	public function update_order_status( WP_REST_Request $request ): WP_REST_Response {
		$o = carmilla_bridge_woo_active() ? wc_get_order( (int) $request['id'] ) : null;
		if ( ! $o ) {
			return carmilla_bridge_error( 'سفارش یافت نشد', 404, 'NOT_FOUND', 'api/admin/orders' );
		}
		$status = strtoupper( (string) ( $request->get_json_params()['status'] ?? '' ) );
		if ( $status === '' ) {
			return carmilla_bridge_error( 'وضعیت نامعتبر است', 400, 'INVALID_STATUS', 'api/admin/orders' );
		}
		$o->update_meta_data( '_cb_app_status', $status );
		if ( $status === 'SHIPPED' ) {
			$o->update_meta_data( '_cb_shipped_at', gmdate( 'c' ) );
		}
		$o->set_status( carmilla_bridge_app_status_to_wc( $status ) );
		$o->save();
		return carmilla_bridge_response( null, 200 );
	}

	// ---- categories (product_cat) ------------------------------------------

	private function category_dto( $term ): array {
		return array(
			'id'       => (int) $term->term_id,
			'name'     => $term->name,
			'slug'     => $term->slug,
			'parentId' => $term->parent ? (int) $term->parent : null,
		);
	}

	public function list_categories(): WP_REST_Response {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		$out   = array();
		foreach ( ( is_array( $terms ) ? $terms : array() ) as $t ) {
			$out[] = $this->category_dto( $t );
		}
		return carmilla_bridge_response( $out );
	}

	public function create_category( WP_REST_Request $request ): WP_REST_Response {
		$body = $request->get_json_params();
		$res  = wp_insert_term( sanitize_text_field( (string) ( $body['name'] ?? '' ) ), 'product_cat', array(
			'slug'   => sanitize_title( (string) ( $body['slug'] ?? '' ) ),
			'parent' => (int) ( $body['parentId'] ?? 0 ),
		) );
		if ( is_wp_error( $res ) ) {
			return carmilla_bridge_error( 'ساخت دسته ناموفق بود', 400, 'CREATE_FAILED', 'api/admin/categories' );
		}
		return carmilla_bridge_response( $this->category_dto( get_term( $res['term_id'], 'product_cat' ) ), 201 );
	}

	public function update_category( WP_REST_Request $request ): WP_REST_Response {
		$id   = (int) $request['id'];
		$body = $request->get_json_params();
		$args = array();
		if ( isset( $body['name'] ) ) {
			$args['name'] = sanitize_text_field( (string) $body['name'] );
		}
		if ( isset( $body['slug'] ) ) {
			$args['slug'] = sanitize_title( (string) $body['slug'] );
		}
		if ( isset( $body['parentId'] ) ) {
			$args['parent'] = (int) $body['parentId'];
		}
		$res = wp_update_term( $id, 'product_cat', $args );
		if ( is_wp_error( $res ) ) {
			return carmilla_bridge_error( 'ویرایش ناموفق بود', 400, 'UPDATE_FAILED', 'api/admin/categories' );
		}
		return carmilla_bridge_response( $this->category_dto( get_term( $id, 'product_cat' ) ) );
	}

	public function delete_category( WP_REST_Request $request ): WP_REST_Response {
		wp_delete_term( (int) $request['id'], 'product_cat' );
		return carmilla_bridge_response( null, 204 );
	}

	// ---- discounts (WooCommerce coupons) -----------------------------------

	private function discount_dto( WC_Coupon $c ): array {
		$type = $c->get_discount_type() === 'percent' ? 'PERCENTAGE' : 'FIXED_AMOUNT';
		return array(
			'id'                => (int) $c->get_id(),
			'code'              => $c->get_code(),
			'type'              => $type,
			'value'             => (float) $c->get_amount(),
			'maxDiscountAmount' => null,
			'minOrderAmount'    => $c->get_minimum_amount() ? (float) $c->get_minimum_amount() : null,
			'startDate'         => null,
			'endDate'           => $c->get_date_expires() ? $c->get_date_expires()->date( 'c' ) : null,
			'usageLimit'        => $c->get_usage_limit() ?: null,
			'usageCount'        => (int) $c->get_usage_count(),
			'isActive'          => true,
		);
	}

	public function list_discounts(): WP_REST_Response {
		if ( ! carmilla_bridge_woo_active() ) {
			return carmilla_bridge_response( array() );
		}
		$posts = get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => 'publish', 'numberposts' => 100 ) );
		$out   = array();
		foreach ( $posts as $p ) {
			$out[] = $this->discount_dto( new WC_Coupon( $p->ID ) );
		}
		return carmilla_bridge_response( $out );
	}

	public function create_discount( WP_REST_Request $request ): WP_REST_Response {
		if ( ! carmilla_bridge_woo_active() ) {
			return carmilla_bridge_error( 'WooCommerce غیرفعال است', 400, 'WOO_INACTIVE', 'api/admin/discounts' );
		}
		$body   = $request->get_json_params();
		$coupon = new WC_Coupon();
		$coupon->set_code( sanitize_text_field( (string) ( $body['code'] ?? '' ) ) );
		$coupon->set_discount_type( ( strtoupper( (string) ( $body['type'] ?? '' ) ) === 'PERCENTAGE' ) ? 'percent' : 'fixed_cart' );
		$coupon->set_amount( (float) ( $body['value'] ?? 0 ) );
		if ( ! empty( $body['minOrderAmount'] ) ) {
			$coupon->set_minimum_amount( (float) $body['minOrderAmount'] );
		}
		if ( ! empty( $body['usageLimit'] ) ) {
			$coupon->set_usage_limit( (int) $body['usageLimit'] );
		}
		if ( ! empty( $body['endDate'] ) ) {
			$coupon->set_date_expires( strtotime( (string) $body['endDate'] ) );
		}
		$coupon->save();
		return carmilla_bridge_response( $this->discount_dto( $coupon ), 201 );
	}

	public function update_discount( WP_REST_Request $request ): WP_REST_Response {
		$id = (int) $request['id'];
		if ( ! carmilla_bridge_woo_active() || get_post_type( $id ) !== 'shop_coupon' ) {
			return carmilla_bridge_error( 'کد تخفیف یافت نشد', 404, 'NOT_FOUND', 'api/admin/discounts' );
		}
		$coupon = new WC_Coupon( $id );
		if ( ! $coupon || ! $coupon->get_id() ) {
			return carmilla_bridge_error( 'کد تخفیف یافت نشد', 404, 'NOT_FOUND', 'api/admin/discounts' );
		}
		$body = $request->get_json_params();
		if ( isset( $body['value'] ) ) {
			$coupon->set_amount( (float) $body['value'] );
		}
		if ( isset( $body['type'] ) ) {
			$coupon->set_discount_type( strtoupper( (string) $body['type'] ) === 'PERCENTAGE' ? 'percent' : 'fixed_cart' );
		}
		if ( isset( $body['minOrderAmount'] ) ) {
			$coupon->set_minimum_amount( (float) $body['minOrderAmount'] );
		}
		if ( isset( $body['usageLimit'] ) ) {
			$coupon->set_usage_limit( (int) $body['usageLimit'] );
		}
		if ( array_key_exists( 'endDate', $body ) ) {
			$coupon->set_date_expires( $body['endDate'] ? strtotime( (string) $body['endDate'] ) : null );
		}
		$coupon->save();
		return carmilla_bridge_response( $this->discount_dto( $coupon ) );
	}

	public function delete_discount( WP_REST_Request $request ): WP_REST_Response {
		$id = (int) $request['id'];
		if ( get_post_type( $id ) !== 'shop_coupon' ) {
			return carmilla_bridge_error( 'کد تخفیف یافت نشد', 404, 'NOT_FOUND', 'api/admin/discounts' );
		}
		wp_delete_post( $id, true );
		return carmilla_bridge_response( null, 204 );
	}



	// ---- course requests (cb_course_request CPT) ---------------------------

	public function course_requests(): WP_REST_Response {
		$posts = get_posts( array( 'post_type' => 'cb_course_request', 'post_status' => array( 'publish', 'pending', 'draft' ), 'numberposts' => 200 ) );
		$out   = array();
		foreach ( $posts as $p ) {
			$out[] = array(
				'id'        => (int) $p->ID,
				'title'     => get_the_title( $p ),
				'body'      => $p->post_content,
				'likes'     => (int) get_post_meta( $p->ID, 'cb_likes', true ),
				'userId'    => (int) $p->post_author,
				'createdAt' => carmilla_bridge_iso( $p->post_date_gmt ),
			);
		}
		return carmilla_bridge_response( $out );
	}

	public function delete_course_request( WP_REST_Request $request ): WP_REST_Response {
		$id = (int) $request['id'];
		if ( get_post_type( $id ) !== 'cb_course_request' ) {
			return carmilla_bridge_error( 'درخواست یافت نشد', 404, 'NOT_FOUND', 'api/admin/course-requests' );
		}
		wp_delete_post( $id, true );
		return carmilla_bridge_response( null, 204 );
	}

	// ---- return requests (aggregated from user meta) -----------------------

	public function return_requests( WP_REST_Request $request = null ): WP_REST_Response {
		if ( $request && ( $request->has_param( 'page' ) || $request->has_param( 'per_page' ) || '1' === (string) $request->get_param( 'paginated' ) ) ) {
			$page     = max( 0, (int) $request->get_param( 'page' ) );
			$per_page = max( 1, min( 100, (int) ( $request->get_param( 'per_page' ) ?: 50 ) ) );
			$res      = \Carmilla\Core\Admin\AdminItemOwnershipIndex::list_paginated_items(
				\Carmilla\Core\Admin\AdminItemOwnershipIndex::TYPE_RETURN,
				$page,
				$per_page
			);
			return \Carmilla\Core\Rest\RestInfrastructure::paginated_response( $res['items'], $res['total'], $res['page'], $res['perPage'] );
		}
		$users = get_users( array( 'meta_key' => 'cb_returns', 'number' => 500 ) );
		$out   = array();
		foreach ( $users as $u ) {
			foreach ( (array) get_user_meta( $u->ID, 'cb_returns', true ) as $r ) {
				$r['userId']   = (int) $u->ID;
				$r['userName'] = $u->display_name;
				$out[]         = $r;
			}
		}
		return carmilla_bridge_response( $out );
	}

	public function update_return( WP_REST_Request $request ): WP_REST_Response {
		$id     = (int) $request['id'];
		$body   = $request->get_json_params();
		$status = sanitize_text_field( (string) ( $body['status'] ?? 'APPROVED' ) );

		$owner_id = class_exists( '\Carmilla\Core\Admin\AdminItemOwnershipIndex' )
			? \Carmilla\Core\Admin\AdminItemOwnershipIndex::resolve_owner(
				\Carmilla\Core\Admin\AdminItemOwnershipIndex::TYPE_RETURN,
				$id,
				true
			)
			: null;

		if ( null !== $owner_id ) {
			$u       = get_userdata( $owner_id );
			$list    = (array) get_user_meta( $owner_id, 'cb_returns', true );
			$changed = false;
			$updated = null;
			foreach ( $list as &$r ) {
				if ( is_array( $r ) && (int) ( $r['id'] ?? 0 ) === $id ) {
					$r['status']     = $status;
					$r['adminNote']  = isset( $body['adminNote'] ) ? sanitize_text_field( (string) $body['adminNote'] ) : null;
					$r['resolvedAt'] = gmdate( 'c' );
					$r['userId']     = (int) $owner_id;
					$r['userName']   = $u ? $u->display_name : '';
					$changed         = true;
					$updated         = $r;
				}
			}
			unset( $r );
			if ( $changed ) {
				update_user_meta( $owner_id, 'cb_returns', $list );
				return carmilla_bridge_response( $updated );
			}
		}

		return carmilla_bridge_error( 'درخواست یافت نشد', 404, 'NOT_FOUND', 'api/admin/return-requests' );
	}
}

if ( ! class_exists( 'CB_Admin_Controller', false ) ) { class_alias( 'Carmilla_Bridge_Admin_Controller', 'CB_Admin_Controller' ); }
