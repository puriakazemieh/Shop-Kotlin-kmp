<?php
/**
 * Real WordPress + WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-020:
 * Product & Platform Payment Policy Router (`physical` / `live` / `digital` / `mixed` basket rules)
 * across Web, PWA, Android Direct, Android Google Play, iOS App Store, Desktop + REST & CheckoutSession enforcement.
 *
 * Run inside WordPress Docker container from Plugin AND Theme hosts:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-policy-router-020.php
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-payment-policy-router-020.php
 */

declare(strict_types=1);

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Payment\CheckoutSessionService;
use Carmilla\Core\Payment\PaymentPolicyRouter;
use Carmilla\Core\Payment\PaymentRestController;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\ProviderCapabilityRegistry;

if ( ! function_exists( 'carmilla_test_assert_020' ) ) {
    function carmilla_test_assert_020( bool $condition, string $message ): void {
        if ( ! $condition ) {
            throw new \RuntimeException( "FAIL: {$message}" );
        }
        fwrite( STDOUT, "PASS: {$message}\n" );
    }
}

if ( ! class_exists( 'Carmilla_Kernel', false ) ) {
    fwrite( STDERR, "FAIL: Carmilla_Kernel not booted.\n" );
    exit( 1 );
}

try {
    carmilla_test_assert_020(
        class_exists( PaymentPolicyRouter::class ),
        'PaymentPolicyRouter class is loaded in Shared Core'
    );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    exit( 1 );
}

PaymentSchemaMigration::ensure_schema();
PaymentRestController::register_routes();

$prev_gates   = get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, null );
$prev_secrets = get_option( ProviderCapabilityRegistry::OPTION_SECRETS, null );
$prev_claims  = get_option( 'carmilla_license_claims', null );

update_option( 'carmilla_license_claims', [
    'status'     => 'active',
    'site_url'   => get_site_url(),
    'expires_at' => time() + 86400,
    'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
] );
update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
    'zarinpal' => [ 'gateStatus' => 'PASSED', 'sandbox' => true ],
], false );
update_option( ProviderCapabilityRegistry::OPTION_SECRETS, [
    'zarinpal' => [ 'merchant_id' => 'zp_policy_020_merchant_00000000000000' ],
], false );

$uid_owner   = wp_create_user( 'p05_020_o_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_020_o_' . time() . '@example.test' );
$uid_foreign = wp_create_user( 'p05_020_f_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_020_f_' . time() . '@example.test' );

global $wpdb;
$tables          = PaymentSchemaMigration::get_table_names();
$created_orders  = [];
$created_intents = [];
$exit_code       = 0;

$make_custom_order = static function ( int $customer_id, array $lines ) use ( &$created_orders ): \WC_Order {
    $order = wc_create_order( [ 'customer_id' => $customer_id ] );
    $order->set_currency( 'IRT' );
    foreach ( $lines as $line ) {
        $fee = new \WC_Order_Item_Fee();
        $fee->set_name( (string) $line['name'] );
        $fee->set_total( (string) ( $line['total'] ?? '25000' ) );
        $fee->set_tax_status( 'none' );
        $fee->add_meta_data( '_carmilla_item_kind', (string) $line['kind'], true );
        if ( ! empty( $line['appointmentId'] ) ) {
            $fee->add_meta_data( '_carmilla_appointment_id', (int) $line['appointmentId'], true );
        }
        $order->add_item( $fee );
    }
    $order->calculate_totals( false );
    $order->save();
    $created_orders[] = (int) $order->get_id();
    return $order;
};

try {
    // 1. Physical order allows external checkout & COD across all platforms (web, pwa, android_direct, android_play, ios_appstore)
    $ord_phys = $make_custom_order( $uid_owner, [
        [ 'name' => 'کتاب طراحی محصول', 'kind' => 'physical', 'total' => '30000' ],
    ] );
    foreach ( [ 'web', 'pwa', 'android_direct', 'android_play', 'ios_appstore', 'desktop' ] as $plat ) {
        $ev = PaymentPolicyRouter::evaluate( [ 'order' => $ord_phys, 'platform' => $plat, 'providerId' => 'zarinpal' ] );
        carmilla_test_assert_020(
            true === $ev['allowed']
            && true === $ev['codAllowed']
            && PaymentPolicyRouter::BASKET_PHYSICAL === $ev['basketKind']
            && PaymentPolicyRouter::ROUTE_EXTERNAL_CHECKOUT === $ev['paymentRoute'],
            "Physical order permits ZarinPal + COD on platform '{$plat}'"
        );
    }

    $sess_phys_play = CheckoutSessionService::create_session( $uid_owner, [
        'orderId'        => (int) $ord_phys->get_id(),
        'providerId'     => 'zarinpal',
        'platform'       => 'android_play',
        'idempotencyKey' => 'pol_phys_play_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_020(
        ! is_wp_error( $sess_phys_play ) && ! empty( $sess_phys_play['sessionToken'] ),
        'CheckoutSession succeeds on android_play for PHYSICAL order'
    );
    $created_intents[] = (string) $sess_phys_play['intentId'];

    // 2. Live 1:1 appointment order: external allowed + playReviewRequired on Play; COD rejected!
    $ord_live = $make_custom_order( $uid_owner, [
        [ 'name' => 'مشاوره تخصصی زنده ۱:۱', 'kind' => 'live', 'appointmentId' => 5501, 'total' => '50000' ],
    ] );
    $ev_live_play = PaymentPolicyRouter::evaluate( [ 'order' => $ord_live, 'platform' => 'android_play', 'providerId' => 'zarinpal' ] );
    carmilla_test_assert_020(
        true === $ev_live_play['allowed']
        && true === $ev_live_play['playReviewRequired']
        && 'EXTERNAL_WITH_PLAY_LIVE_REVIEW' === $ev_live_play['policyCode']
        && false === $ev_live_play['codAllowed'],
        'Live 1:1 consultation permits external gateway on android_play with playReviewRequired=true and blocks COD'
    );
    $ev_live_cod = PaymentPolicyRouter::evaluate( [ 'order' => $ord_live, 'platform' => 'web', 'providerId' => 'cod' ] );
    carmilla_test_assert_020(
        false === $ev_live_cod['allowed'] && 'COD_PHYSICAL_ONLY' === $ev_live_cod['policyCode'],
        'COD rejected for non-physical LIVE order'
    );

    // 3. Digital order (course / digital download / psych test):
    //    Allowed on web/pwa/android_direct/desktop; STRICTLY BLOCKED on android_play & ios_appstore!
    $ord_dig = $make_custom_order( $uid_owner, [
        [ 'name' => 'دوره جامع ویدیویی (دیجیتال)', 'kind' => 'digital', 'total' => '40000' ],
    ] );
    $sess_dig_web = CheckoutSessionService::create_session( $uid_owner, [
        'orderId'        => (int) $ord_dig->get_id(),
        'providerId'     => 'zarinpal',
        'platform'       => 'pwa',
        'idempotencyKey' => 'pol_dig_pwa_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_020( ! is_wp_error( $sess_dig_web ), 'CheckoutSession succeeds on PWA for DIGITAL order' );
    $created_intents[] = (string) $sess_dig_web['intentId'];

    // Attempt bypass by sending forged basketKind=physical for a real digital WC_Order on android_play -> MUST FAIL CLOSED!
    $blk_dig_play = CheckoutSessionService::create_session( $uid_owner, [
        'orderId'        => (int) $ord_dig->get_id(),
        'providerId'     => 'zarinpal',
        'platform'       => 'android_play',
        'basketKind'     => 'PHYSICAL', // forged client hint ignored!
        'idempotencyKey' => 'pol_dig_play_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_020(
        is_wp_error( $blk_dig_play )
        && 'PAYMENT_POLICY_BLOCKED' === $blk_dig_play->get_error_code()
        && 422 === (int) ( $blk_dig_play->get_error_data()['status'] ?? 0 )
        && 'PLAY_BILLING_OR_CONSUMPTION_ONLY' === ( $blk_dig_play->get_error_data()['policy']['policyCode'] ?? '' ),
        'Server blocks android_play external checkout for DIGITAL WC_Order (422 PAYMENT_POLICY_BLOCKED, ignores forged hints)'
    );

    $blk_dig_ios = CheckoutSessionService::create_session( $uid_owner, [
        'orderId'        => (int) $ord_dig->get_id(),
        'providerId'     => 'zarinpal',
        'platform'       => 'ios_appstore',
        'idempotencyKey' => 'pol_dig_ios_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_020(
        is_wp_error( $blk_dig_ios )
        && 'APP_STORE_IAP_OR_CONSUMPTION_ONLY' === ( $blk_dig_ios->get_error_data()['policy']['policyCode'] ?? '' ),
        'Server blocks ios_appstore external checkout for DIGITAL WC_Order'
    );

    // 4. Mixed Basket Rules:
    //    4a: physical + live -> MIXED_PHYSICAL_LIVE (allowed on all platforms with playReviewRequired on Play)
    $ord_mix_pl = $make_custom_order( $uid_owner, [
        [ 'name' => 'پکیج چاپی', 'kind' => 'physical', 'total' => '20000' ],
        [ 'name' => 'جلسه مشاوره', 'kind' => 'live', 'appointmentId' => 5502, 'total' => '30000' ],
    ] );
    $ev_mix_pl = PaymentPolicyRouter::evaluate( [ 'order' => $ord_mix_pl, 'platform' => 'android_play', 'providerId' => 'zarinpal' ] );
    carmilla_test_assert_020(
        true === $ev_mix_pl['allowed']
        && PaymentPolicyRouter::BASKET_MIXED_PHYSICAL_LIVE === $ev_mix_pl['basketKind']
        && false === $ev_mix_pl['splitRequired']
        && true === $ev_mix_pl['playReviewRequired'],
        'Mixed physical+live allowed on android_play without split (playReviewRequired=true)'
    );

    //    4b: physical + digital -> MIXED_WITH_DIGITAL -> allowed on android_direct/web; SPLIT_REQUIRED on android_play & ios_appstore!
    $ord_mix_pd = $make_custom_order( $uid_owner, [
        [ 'name' => 'کالای فیزیکی', 'kind' => 'physical', 'total' => '25000' ],
        [ 'name' => 'دوره آنلاین', 'kind' => 'digital', 'total' => '35000' ],
    ] );
    $sess_mix_direct = CheckoutSessionService::create_session( $uid_owner, [
        'orderId'        => (int) $ord_mix_pd->get_id(),
        'providerId'     => 'zarinpal',
        'platform'       => 'android_direct',
        'idempotencyKey' => 'pol_mix_dir_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_020( ! is_wp_error( $sess_mix_direct ), 'Mixed physical+digital permitted cleanly on android_direct' );
    $created_intents[] = (string) $sess_mix_direct['intentId'];

    $blk_mix_play = CheckoutSessionService::create_session( $uid_owner, [
        'orderId'        => (int) $ord_mix_pd->get_id(),
        'providerId'     => 'zarinpal',
        'platform'       => 'android_play',
        'idempotencyKey' => 'pol_mix_play_' . bin2hex( random_bytes( 4 ) ),
    ] );
    $mix_policy = is_wp_error( $blk_mix_play ) ? (array) ( $blk_mix_play->get_error_data()['policy'] ?? [] ) : [];
    carmilla_test_assert_020(
        is_wp_error( $blk_mix_play )
        && 'PAYMENT_POLICY_BLOCKED' === $blk_mix_play->get_error_code()
        && true === ( $mix_policy['splitRequired'] ?? false )
        && PaymentPolicyRouter::ROUTE_SPLIT_REQUIRED === ( $mix_policy['paymentRoute'] ?? '' )
        && 1 === count( (array) ( $mix_policy['splitGroups']['externalEligible'] ?? [] ) )
        && 1 === count( (array) ( $mix_policy['splitGroups']['storeBillingOrConsumptionOnly'] ?? [] ) ),
        'Mixed physical+digital on android_play fails closed (422) with SPLIT_REQUIRED and separated splitGroups'
    );

    // 5. REST Endpoints: GET /api/payments/methods + POST /api/payments/policy/evaluate ownership & filtering
    wp_set_current_user( $uid_owner );
    $req_methods = new \WP_REST_Request( 'GET', '/carmilla/v1/api/payments/methods' );
    $req_methods->set_param( 'platform', 'android_play' );
    $req_methods->set_param( 'basketKind', 'DIGITAL' );
    $resp_methods = rest_do_request( $req_methods );
    $data_methods = (array) $resp_methods->get_data();
    $zp_method    = null;
    foreach ( (array) ( $data_methods['methods'] ?? [] ) as $m ) {
        if ( 'zarinpal' === ( $m['id'] ?? '' ) ) {
            $zp_method = $m;
            break;
        }
    }
    carmilla_test_assert_020(
        200 === $resp_methods->get_status()
        && is_array( $zp_method )
        && false === ( $zp_method['available'] ?? true )
        && false === ( $zp_method['policyAllowed'] ?? true )
        && 'PLAY_BILLING_OR_CONSUMPTION_ONLY' === ( $data_methods['policy']['policyCode'] ?? '' ),
        'GET /api/payments/methods?platform=android_play&basketKind=DIGITAL hides external gateways and reports policy'
    );

    // Ownership check on POST /api/payments/policy/evaluate
    wp_set_current_user( $uid_foreign );
    $req_eval_for = new \WP_REST_Request( 'POST', '/carmilla/v1/api/payments/policy/evaluate' );
    $req_eval_for->set_header( 'Content-Type', 'application/json' );
    $req_eval_for->set_body( wp_json_encode( [
        'orderId'  => (int) $ord_mix_pd->get_id(),
        'platform' => 'android_play',
    ] ) );
    $resp_eval_for = rest_do_request( $req_eval_for );
    carmilla_test_assert_020( 403 === $resp_eval_for->get_status(), 'Foreign user blocked (403) from evaluating policy on another user order' );

    wp_set_current_user( $uid_owner );
    $req_eval_own = new \WP_REST_Request( 'POST', '/carmilla/v1/api/payments/policy/evaluate' );
    $req_eval_own->set_header( 'Content-Type', 'application/json' );
    $req_eval_own->set_body( wp_json_encode( [
        'orderId'  => (int) $ord_mix_pd->get_id(),
        'platform' => 'android_play',
    ] ) );
    $resp_eval_own = rest_do_request( $req_eval_own );
    $eval_data     = (array) $resp_eval_own->get_data();
    carmilla_test_assert_020(
        200 === $resp_eval_own->get_status()
        && true === ( $eval_data['splitRequired'] ?? false )
        && 'MIXED_BASKET_SPLIT_REQUIRED' === ( $eval_data['policyCode'] ?? '' ),
        'POST /api/payments/policy/evaluate returns server-verified split decision for owned order'
    );

    fwrite( STDOUT, "ALL P05-PAYMENT-CODE-020 TESTS PASSED\n" );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    $exit_code = 1;
} finally {
    wp_set_current_user( 0 );
    foreach ( $created_orders as $oid ) {
        wp_delete_post( $oid, true );
    }
    wp_delete_user( $uid_owner );
    wp_delete_user( $uid_foreign );
    foreach ( $created_intents as $iid ) {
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
}
exit( $exit_code );
