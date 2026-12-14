<?php
/**
 * Integration & Unit Verification Suite for P05-PAYMENT-CODE-011:
 * ZarinPal reverse.json, capability-gated fallback, and manual-review refund workflow.
 *
 * Run inside WordPress Docker container from Plugin AND Theme hosts:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-zarinpal-refund-reverse-011.php
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-zarinpal-refund-reverse-011.php
 */

declare(strict_types=1);

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Catalog\CapabilityResolver;
use Carmilla\Core\Payment\CallbackVerifierService;
use Carmilla\Core\Payment\CheckoutSessionService;
use Carmilla\Core\Payment\HostedRedirectService;
use Carmilla\Core\Payment\OutboxFulfillmentService;
use Carmilla\Core\Payment\PaymentLockIdempotencyService;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\PaymentStateMachine;
use Carmilla\Core\Payment\ProviderCapabilityRegistry;
use Carmilla\Core\Payment\ZarinPalProvider;
use Carmilla\Core\Payment\ZarinPalRefundWorkflowService;

if ( ! function_exists( 'carmilla_test_assert' ) ) {
    function carmilla_test_assert( bool $condition, string $message ): void {
        if ( ! $condition ) {
            fwrite( STDERR, "FAIL: {$message}\n" );
            exit( 1 );
        }
        fwrite( STDOUT, "PASS: {$message}\n" );
    }
}

if ( ! class_exists( 'Carmilla_Kernel', false ) ) {
    fwrite( STDERR, "FAIL: Carmilla_Kernel not booted by WordPress.\n" );
    exit( 1 );
}
PaymentSchemaMigration::ensure_schema();

carmilla_test_assert(
    class_exists( ZarinPalRefundWorkflowService::class ),
    'ZarinPalRefundWorkflowService class is loaded'
);

if ( ! class_exists( 'WC_Payment_Gateway' ) || ! function_exists( 'wc_create_order' ) ) {
    fwrite( STDERR, "FAIL: WooCommerce must be active in test container.\n" );
    exit( 1 );
}

// Track HTTP calls made by ZarinPalProvider::reverse_payment
$zp_http_calls   = [];
$zp_mock_handler = static function ( $preempt, $args, $url ) use ( &$zp_http_calls ) {
    if ( false === strpos( (string) $url, 'zarinpal.com' ) ) {
        return $preempt;
    }
    $body = json_decode( (string) ( $args['body'] ?? '' ), true );
    $body = is_array( $body ) ? $body : [];
    $zp_http_calls[] = [ 'url' => (string) $url, 'body' => $body ];

    if ( false !== strpos( (string) $url, '/pg/v4/payment/request.json' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [ 'data' => [ 'code' => 100, 'authority' => 'A00000000000000000000000000000011011' ] ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }
    if ( false !== strpos( (string) $url, '/pg/v4/payment/verify.json' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [ 'data' => [ 'code' => 100, 'ref_id' => 7788990011, 'card_pan' => '603799******1111' ] ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }
    if ( false !== strpos( (string) $url, '/pg/v4/payment/reverse.json' ) ) {
        $auth = (string) ( $body['authority'] ?? '' );
        if ( false !== strpos( $auth, 'IP62' ) ) {
            return [
                'headers'  => [],
                'body'     => wp_json_encode( [ 'data' => [], 'errors' => [ 'code' => -62, 'message' => 'Terminal ip limit must be active' ] ] ),
                'response' => [ 'code' => 403, 'message' => 'Forbidden' ],
            ];
        }
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [ 'data' => [ 'code' => 100, 'message' => 'Reversed' ], 'errors' => [] ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }
    return $preempt;
};
add_filter( 'pre_http_request', $zp_http_calls_cb = $zp_mock_handler, 10, 3 );

// Backup options & DB cleanup helpers
$prev_gates   = get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, null );
$prev_secrets = get_option( ProviderCapabilityRegistry::OPTION_SECRETS, null );
$prev_claims  = get_option( 'carmilla_license_claims', null );

update_option( 'carmilla_license_claims', [
    'status'     => 'active',
    'site_url'   => get_site_url(),
    'expires_at' => time() + 86400,
    'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
] );
update_option( ProviderCapabilityRegistry::OPTION_SECRETS, [
    'zarinpal' => [ 'merchant_id' => '11111111-1111-1111-1111-111111111111' ],
], false );

$uid = wp_create_user( 'p05_011_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_011_' . time() . '@example.test' );
carmilla_test_assert( ! is_wp_error( $uid ) && $uid > 0, 'Test customer created' );

$admin_id = wp_create_user( 'p05_011_adm_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_011_adm_' . time() . '@example.test' );
carmilla_test_assert( ! is_wp_error( $admin_id ) && $admin_id > 0, 'Test admin created' );
$adm_user = new WP_User( $admin_id );
$adm_user->set_role( 'administrator' );

global $wpdb;
$tables = PaymentSchemaMigration::get_table_names();
$created_orders = [];

$make_paid_intent = static function ( string $tag, string $authority, int $total_toman = 12000 ) use ( $uid, &$created_orders, $wpdb, $tables ): array {
    $order = wc_create_order( [ 'customer_id' => $uid ] );
    $order->set_currency( 'IRT' );
    $order->set_total( (string) $total_toman );
    $order->save();
    $created_orders[] = (int) $order->get_id();

    $intent_id = 'pi_011_' . $tag . '_' . bin2hex( random_bytes( 4 ) );
    $now       = gmdate( 'Y-m-d H:i:s' );
    $amount_irr = $total_toman * 10;

    $wpdb->insert(
        $tables['intents'],
        [
            'intent_id'          => $intent_id,
            'idempotency_key'    => 'idem_' . $intent_id,
            'order_id'           => (int) $order->get_id(),
            'user_id'            => $uid,
            'provider_id'        => 'zarinpal',
            'host_mode'          => 'test',
            'amount_irr'         => $amount_irr,
            'refunded_irr'       => 0,
            'currency'           => 'IRR',
            'status'             => PaymentStateMachine::STATE_DELIVERED,
            'provider_authority' => $authority,
            'provider_ref'       => 'ref_' . $intent_id,
            'session_token'      => 'sess_' . $intent_id,
            'financial_effects'  => 1,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]
    );
    $wpdb->insert(
        $tables['events'],
        [
            'event_id'    => 'pe_' . bin2hex( random_bytes( 8 ) ),
            'intent_id'   => $intent_id,
            'event_type'  => PaymentStateMachine::EVENT_VERIFIED,
            'from_status' => PaymentStateMachine::STATE_PENDING_REDIRECT,
            'to_status'   => PaymentStateMachine::STATE_VERIFIED,
            'host_mode'   => 'test',
            'amount_irr'  => $amount_irr,
            'occurred_at' => $now,
        ]
    );

    return [ 'intent_id' => $intent_id, 'order_id' => (int) $order->get_id(), 'amount_irr' => $amount_irr, 'verified_ts' => strtotime( $now . ' UTC' ) ];
};

// Case 1: Default capability gate (reverse=false, refund=false, partial_refund=false) -> Fail-safe MANUAL_REVIEW!
update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
    'zarinpal' => [ 'gateStatus' => 'PASSED', 'sandbox' => true ],
], false );

$case1 = $make_paid_intent( 'default_manual', 'A00000000000000000000000000000000001' );
$zp_http_calls = [];
$res1 = ZarinPalRefundWorkflowService::request_refund_or_reverse(
    $case1['intent_id'],
    $case1['amount_irr'],
    'rf_idem_011_1_' . $case1['intent_id'],
    'درخواست استرداد مشتری',
    $case1['verified_ts'] + 120
);
carmilla_test_assert( ! is_wp_error( $res1 ) && ! empty( $res1['ok'] ), 'Default gate fail-safe succeeds into manual review queue' );
carmilla_test_assert( 'manual_review' === ( $res1['mode'] ?? '' ), 'Default gate chooses manual_review instead of fake automatic refund' );
carmilla_test_assert( PaymentStateMachine::STATE_REFUND_MANUAL_REVIEW === ( $res1['intentStatus'] ?? '' ), 'Intent transitions to REFUND_MANUAL_REVIEW' );
carmilla_test_assert( 0 === count( $zp_http_calls ), 'No ZarinPal reverse/refund HTTP call attempted when account capabilities are false' );

// Idempotent replay on same key
$res1_dup = ZarinPalRefundWorkflowService::request_refund_or_reverse(
    $case1['intent_id'],
    $case1['amount_irr'],
    'rf_idem_011_1_' . $case1['intent_id'],
    'درخواست مجدد'
);
carmilla_test_assert( ! empty( $res1_dup['duplicate'] ) && $res1_dup['refundId'] === $res1['refundId'], 'Duplicate refund idempotency key returns identical manual review record' );

// Manual review queue listing + admin resolution
$queue = ZarinPalRefundWorkflowService::list_manual_reviews();
$found_in_queue = false;
foreach ( $queue as $q_item ) {
    if ( ( $q_item['refundId'] ?? '' ) === $res1['refundId'] ) {
        $found_in_queue = true;
    }
}
carmilla_test_assert( $found_in_queue, 'Queued manual review item appears in admin manual review queue' );

$resolved1 = ZarinPalRefundWorkflowService::resolve_manual_review(
    (string) $res1['refundId'],
    $admin_id,
    'IR-BANK-998877',
    'واریز دستی از پنل زرین‌پال انجام شد'
);
carmilla_test_assert( ! is_wp_error( $resolved1 ) && ! empty( $resolved1['ok'] ), 'Admin resolves manual review successfully' );
carmilla_test_assert( PaymentStateMachine::STATE_REFUNDED === ( $resolved1['intentStatus'] ?? '' ), 'Manual resolution transitions full refund to REFUNDED' );
$outbox_rows1 = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$tables['outbox']}` WHERE intent_id = %s", $case1['intent_id'] ), ARRAY_A );
carmilla_test_assert( ! empty( $outbox_rows1 ) && 'ENTITLEMENT_REVOKE' === ( $outbox_rows1[0]['effect_type'] ?? '' ), 'Full manual refund enqueues ENTITLEMENT_REVOKE outbox effect' );

// Case 2: reverse capability enabled, FULL amount within 30 min -> executes reverse.json -> REVERSED + revoke
update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
    'zarinpal' => [ 'gateStatus' => 'PASSED', 'sandbox' => true, 'reverse_supported' => true ],
], false );

$case2 = $make_paid_intent( 'rev_ok', 'A00000000000000000000000000000000002' );
$zp_http_calls = [];
$res2 = ZarinPalRefundWorkflowService::request_refund_or_reverse(
    $case2['intent_id'],
    $case2['amount_irr'],
    'rf_idem_011_2_' . $case2['intent_id'],
    'لغو آنی زیر ۳۰ دقیقه',
    $case2['verified_ts'] + 600
);
carmilla_test_assert( ! is_wp_error( $res2 ) && 'reversed' === ( $res2['mode'] ?? '' ), 'Eligible full amount within 30 min executes reverse.json' );
carmilla_test_assert( PaymentStateMachine::STATE_REVERSED === ( $res2['intentStatus'] ?? '' ), 'Intent transitions to REVERSED' );
carmilla_test_assert( 1 === count( $zp_http_calls ) && false !== strpos( $zp_http_calls[0]['url'], '/pg/v4/payment/reverse.json' ), 'Calls ZarinPal v4 /pg/v4/payment/reverse.json' );
$outbox_rows2 = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$tables['outbox']}` WHERE intent_id = %s", $case2['intent_id'] ), ARRAY_A );
carmilla_test_assert( ! empty( $outbox_rows2 ) && 'ENTITLEMENT_REVOKE' === ( $outbox_rows2[0]['effect_type'] ?? '' ), 'Reverse triggers ENTITLEMENT_REVOKE outbox effect' );

// Case 3: reverse enabled, >30 min elapsed -> NO reverse HTTP call, fails safe into MANUAL_REVIEW
$case3 = $make_paid_intent( 'rev_expired', 'A00000000000000000000000000000000003' );
$zp_http_calls = [];
$res3 = ZarinPalRefundWorkflowService::request_refund_or_reverse(
    $case3['intent_id'],
    $case3['amount_irr'],
    'rf_idem_011_3_' . $case3['intent_id'],
    'لغو بعد از ۳۵ دقیقه',
    $case3['verified_ts'] + 2100
);
carmilla_test_assert( ! is_wp_error( $res3 ) && 'manual_review' === ( $res3['mode'] ?? '' ), 'Expired >30 min window falls back cleanly to manual_review' );
carmilla_test_assert( 0 === count( $zp_http_calls ), 'No reverse.json call fired once 30 min window has expired' );

// Case 4: reverse enabled, PARTIAL amount -> partial_refund unsupported -> fails safe into MANUAL_REVIEW, resolved as PARTIALLY_REFUNDED
$case4 = $make_paid_intent( 'rev_partial', 'A00000000000000000000000000000000004', 20000 );
$zp_http_calls = [];
$res4 = ZarinPalRefundWorkflowService::request_refund_or_reverse(
    $case4['intent_id'],
    50000, // 5,000 IRT of 20,000 IRT
    'rf_idem_011_4_' . $case4['intent_id'],
    'استرداد جزئی',
    $case4['verified_ts'] + 120
);
carmilla_test_assert( ! is_wp_error( $res4 ) && 'manual_review' === ( $res4['mode'] ?? '' ), 'Partial refund falls back safely to manual_review when partial_refund capability is false' );
carmilla_test_assert( 0 === count( $zp_http_calls ), 'Partial refund never invokes full-only reverse.json' );
$resolved4 = ZarinPalRefundWorkflowService::resolve_manual_review(
    (string) $res4['refundId'],
    $admin_id,
    'IR-PARTIAL-5544'
);
carmilla_test_assert( ! is_wp_error( $resolved4 ) && PaymentStateMachine::STATE_PARTIALLY_REFUNDED === ( $resolved4['intentStatus'] ?? '' ), 'Partial manual resolution transitions intent to PARTIALLY_REFUNDED without full revoke' );

// Case 5: reverse enabled, within 30m, ZarinPal returns -62 IP whitelist required -> fails safe into MANUAL_REVIEW
$case5 = $make_paid_intent( 'rev_ip62', 'A0000000000000000000000000000000IP62' );
$zp_http_calls = [];
$res5 = ZarinPalRefundWorkflowService::request_refund_or_reverse(
    $case5['intent_id'],
    $case5['amount_irr'],
    'rf_idem_011_5_' . $case5['intent_id'],
    'خطای آی‌پی زرین‌پال',
    $case5['verified_ts'] + 60
);
carmilla_test_assert( ! is_wp_error( $res5 ) && 'manual_review' === ( $res5['mode'] ?? '' ), 'ZarinPal -62 IP limit error fails safe into MANUAL_REVIEW instead of silent loss' );
carmilla_test_assert( PaymentStateMachine::STATE_REFUND_MANUAL_REVIEW === ( $res5['intentStatus'] ?? '' ), 'Intent set to REFUND_MANUAL_REVIEW on -62 fallback' );

// Case 6: Admin REST API permission check & refund/resolve endpoints + Woo gateway process_refund()
wp_set_current_user( $uid ); // regular customer must be rejected by admin endpoints
$server = rest_get_server();
$req_unauth = new WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/refund' );
$req_unauth->set_header( 'Content-Type', 'application/json' );
$req_unauth->set_body( wp_json_encode( [ 'intentId' => $case5['intent_id'], 'amountIrr' => $case5['amount_irr'], 'idempotencyKey' => 'unauth_1' ] ) );
$resp_unauth = $server->dispatch( $req_unauth );
carmilla_test_assert( in_array( $resp_unauth->get_status(), [ 401, 403 ], true ), 'Non-admin cannot access /api/admin/payments/refund' );

wp_set_current_user( $admin_id );
$req_list = new WP_REST_Request( 'GET', '/carmilla/v1/api/admin/payments/manual-reviews' );
$resp_list = $server->dispatch( $req_list );
carmilla_test_assert( 200 === $resp_list->get_status(), 'Admin GET /api/admin/payments/manual-reviews returns 200' );

// Resolve Case 5 (-62 fallback queue item) via REST endpoint!
$req_res5 = new WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/refunds/' . $res5['refundId'] . '/resolve' );
$req_res5->set_header( 'Content-Type', 'application/json' );
$req_res5->set_body( wp_json_encode( [ 'bankRef' => 'IR-REST-62001', 'note' => 'Resolved over REST' ] ) );
$resp_res5 = $server->dispatch( $req_res5 );
$data_res5 = $resp_res5->get_data();
carmilla_test_assert(
    200 === $resp_res5->get_status() && PaymentStateMachine::STATE_REFUNDED === ( $data_res5['intentStatus'] ?? '' ),
    'Admin REST POST /api/admin/payments/refunds/{refund_id}/resolve transitions MANUAL_REVIEW -> REFUNDED'
);

$case6 = $make_paid_intent( 'rest_api', 'A00000000000000000000000000000000006' );
$req_ref = new WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/refund' );
$req_ref->set_header( 'Content-Type', 'application/json' );
$req_ref->set_body( wp_json_encode( [
    'intentId'       => $case6['intent_id'],
    'amountIrr'      => $case6['amount_irr'],
    'idempotencyKey' => 'rest_idem_' . $case6['intent_id'],
    'reason'         => 'REST manual review test',
] ) );
$resp_ref = $server->dispatch( $req_ref );
$data_ref = $resp_ref->get_data();
carmilla_test_assert( 200 === $resp_ref->get_status() && 'reversed' === ( $data_ref['mode'] ?? '' ), 'Admin REST /api/admin/payments/refund dispatches workflow cleanly' );

// Gateway adapter process_refund sanity check (default capability = fail safe manual review + WP_Error to Woo)
update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
    'zarinpal' => [ 'gateStatus' => 'PASSED', 'sandbox' => true ],
], false );
$case7 = $make_paid_intent( 'wc_gw', 'A00000000000000000000000000000000007', 15000 );
$gw = new \Carmilla\Core\Payment\WC_Gateway_Carmilla_ZarinPal();
$gw_res = $gw->process_refund( $case7['order_id'], 15000, 'Woo admin click' );
carmilla_test_assert( is_wp_error( $gw_res ) && 'ZARINPAL_MANUAL_REVIEW_QUEUED' === $gw_res->get_error_code(), 'WC_Gateway_Carmilla_ZarinPal::process_refund fails safe by queuing MANUAL_REVIEW and returning WP_Error so Woo avoids fake automated completion' );

// Cleanup
remove_filter( 'pre_http_request', $zp_http_calls_cb, 10 );
foreach ( $created_orders as $oid ) {
    wp_delete_post( $oid, true );
}
wp_delete_user( $uid );
wp_delete_user( $admin_id );
foreach ( [ $case1, $case2, $case3, $case4, $case5, $case6, $case7 ] as $c ) {
    $iid = $c['intent_id'];
    $wpdb->delete( $tables['outbox'], [ 'intent_id' => $iid ] );
    $wpdb->delete( $tables['refunds'], [ 'intent_id' => $iid ] );
    $wpdb->delete( $tables['events'], [ 'intent_id' => $iid ] );
    $wpdb->delete( $tables['intents'], [ 'intent_id' => $iid ] );
}
foreach ( [
    ProviderCapabilityRegistry::OPTION_PROVIDER_GATES => $prev_gates,
    ProviderCapabilityRegistry::OPTION_SECRETS        => $prev_secrets,
    'carmilla_license_claims'                         => $prev_claims,
] as $opt_key => $opt_prev ) {
    if ( null === $opt_prev || false === $opt_prev ) {
        delete_option( $opt_key );
    } else {
        update_option( $opt_key, $opt_prev, false );
    }
}

fwrite( STDOUT, "ALL P05-PAYMENT-CODE-011 TESTS PASSED\n" );
