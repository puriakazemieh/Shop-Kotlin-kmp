<?php
/**
 * Legacy-compatible payment REST facade routed strictly through Shared Core
 * (`Carmilla\Core\Payment\*`).
 *
 * Security invariants (P05-SECURITY-SEC-023):
 * - `/api/payment/request` never trusts client totals or `<= 0` shortcuts, enforces SKU & release
 *   capabilities + PaymentPolicyRouter + Idempotency-Key + HMAC-signed callback state.
 * - `/api/payment/verify` fails closed without HMAC-signed state (`sessionToken`, `nonce`, `exp`, `sig`);
 *   never mutates WC_Order status from untrusted query params and never emits client-trusted status flags.
 *
 *   POST api/payment/request   -> PaymentResponse{ paymentUrl }
 *   GET  api/payment/verify    -> delegates signed state or rejects unsigned probes (403)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Carmilla_Bridge_Payment_Controller {

	public function register_routes(): void {
		$ns = CB_REST_NAMESPACE;

		register_rest_route( $ns, '/api/payment/request', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'request_payment' ),
			'permission_callback' => array( 'CB_Plugin', 'require_login' ),
		) );

		// Gateway return endpoint: strictly fails closed unless signed callback state is valid.
		register_rest_route( $ns, '/api/payment/verify', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'verify_payment' ),
			'permission_callback' => '__return_true',
		) );
	}

	public function request_payment( WP_REST_Request $request ): WP_REST_Response {
		if ( ! carmilla_bridge_woo_active() ) {
			return carmilla_bridge_error( 'WooCommerce غیرفعال است', 400, 'WOO_INACTIVE', 'api/payment/request' );
		}

		if ( ! class_exists( '\Carmilla\Core\Payment\CheckoutSessionService' )
			|| ! class_exists( '\Carmilla\Core\Payment\HostedRedirectService' ) ) {
			return carmilla_bridge_error( 'هسته پرداخت در دسترس نیست', 503, 'PAYMENT_CORE_UNAVAILABLE', 'api/payment/request' );
		}

		$params = (array) $request->get_json_params();
		if ( empty( $params ) ) {
			$params = (array) $request->get_body_params();
		}

		$order_id = (int) ( $params['orderId'] ?? 0 );
		if ( $order_id <= 0 ) {
			return carmilla_bridge_error( 'سفارش یافت نشد', 400, 'INVALID_ORDER_ID', 'api/payment/request' );
		}

		$user_id              = get_current_user_id();
		$params['orderId']    = $order_id;
		$params['providerId'] = strtolower( sanitize_key( (string) ( $params['providerId'] ?? $params['gateway'] ?? 'zarinpal' ) ) );

		$idem_header = $request->get_header( 'Idempotency-Key' );
		$body_idem   = isset( $params['idempotencyKey'] ) ? trim( (string) $params['idempotencyKey'] ) : '';
		if ( ( ! is_string( $idem_header ) || '' === trim( $idem_header ) ) && '' === $body_idem ) {
			$params['idempotencyKey'] = 'legacy_pay_' . $user_id . '_' . $order_id . '_' . bin2hex( random_bytes( 8 ) );
		}

		if ( empty( $params['platform'] ) ) {
			$platform_hdr = $request->get_header( 'X-Carmilla-Platform' );
			if ( is_string( $platform_hdr ) && '' !== trim( $platform_hdr ) ) {
				$params['platform'] = sanitize_text_field( $platform_hdr );
			}
		}

		$session = \Carmilla\Core\Payment\CheckoutSessionService::create_session(
			$user_id,
			$params,
			is_string( $idem_header ) ? $idem_header : null
		);
		if ( is_wp_error( $session ) ) {
			return $this->wp_error_response( $session, 'api/payment/request', 400 );
		}

		$session_token = (string) ( $session['sessionToken'] ?? '' );
		$return_mode   = sanitize_key( (string) ( $params['returnMode'] ?? 'https' ) );
		$redirect      = \Carmilla\Core\Payment\HostedRedirectService::issue_hosted_redirect(
			$user_id,
			$session_token,
			$return_mode,
			true
		);
		if ( is_wp_error( $redirect ) ) {
			return $this->wp_error_response( $redirect, 'api/payment/request', 502 );
		}

		return carmilla_bridge_response( array(
			'paymentUrl' => (string) ( $redirect['checkoutUrl'] ?? '' ),
		) );
	}

	public function verify_payment( WP_REST_Request $request ) {
		if ( ! class_exists( '\Carmilla\Core\Payment\CallbackVerifierService' ) ) {
			return carmilla_bridge_error( 'هسته پرداخت در دسترس نیست', 503, 'PAYMENT_CORE_UNAVAILABLE', 'api/payment/verify' );
		}

		$params = array_merge(
			(array) $request->get_query_params(),
			(array) $request->get_json_params(),
			(array) $request->get_body_params()
		);

		$session_token = trim( (string) ( $params['sessionToken'] ?? '' ) );
		$nonce         = trim( (string) ( $params['nonce'] ?? '' ) );
		$exp           = trim( (string) ( $params['exp'] ?? '' ) );
		$sig           = trim( (string) ( $params['sig'] ?? '' ) );

		// Strictly reject unsigned legacy probes before touching any WooCommerce order.
		if ( '' === $session_token || '' === $nonce || '' === $exp || '' === $sig ) {
			return carmilla_bridge_error(
				'وضعیت امضاشده بازگشت درگاه الزامی است',
				403,
				'INVALID_CALLBACK_STATE',
				'api/payment/verify'
			);
		}

		$provider = strtolower( sanitize_key( (string) ( $params['provider'] ?? 'zarinpal' ) ) );
		if ( '' === $provider ) {
			$provider = 'zarinpal';
		}

		$hmac_hdr = $request->get_header( 'X-Carmilla-Signature' );
		$result   = \Carmilla\Core\Payment\CallbackVerifierService::handle_callback(
			$provider,
			$params,
			(string) $request->get_body(),
			is_string( $hmac_hdr ) ? $hmac_hdr : null
		);
		if ( is_wp_error( $result ) ) {
			return $this->wp_error_response( $result, 'api/payment/verify', 403 );
		}

		$redirect_url = (string) ( $result['redirectUrl'] ?? '' );
		if ( '' !== $redirect_url ) {
			return $this->redirect( $redirect_url );
		}

		return carmilla_bridge_response( $result );
	}

	private function wp_error_response( WP_Error $error, string $route, int $default_status ): WP_REST_Response {
		$data   = $error->get_error_data();
		$status = ( is_array( $data ) && isset( $data['status'] ) ) ? (int) $data['status'] : $default_status;
		return carmilla_bridge_error(
			$error->get_error_message(),
			$status,
			(string) $error->get_error_code(),
			$route
		);
	}

	private function redirect( string $url ) {
		return new WP_REST_Response( null, 302, array( 'Location' => $url ) );
	}
}

if ( ! class_exists( 'CB_Payment_Controller', false ) ) { class_alias( 'Carmilla_Bridge_Payment_Controller', 'CB_Payment_Controller' ); }
