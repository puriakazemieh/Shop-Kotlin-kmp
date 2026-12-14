<?php
/**
 * Real WordPress + Real WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-009
 *
 * Verifies:
 * 1. OutboxFulfillmentService enqueues persistent ENTITLEMENT_GRANT outbox job atomically on VERIFIED
 * 2. Crash injected between S2S verify and grant leaves PENDING outbox row in MariaDB (zero data loss)
 * 3. Crash-recovery outbox sweep (process_pending_outbox / recover_intent) grants paid cb_course enrollment,
 *    cb_appointment confirmation, and user entitlement ledger strictly once
 * 4. Duplicate outbox execution is idempotent (zero duplicate grants / row count stays 1)
 * 5. Full refund / reverse enqueues and executes ENTITLEMENT_REVOKE, revoking course enrollment & appointment confirmation
 * 6. Identical behavior across Theme-only, Plugin-only (TT4), and Co-install host modes
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-outbox-fulfillment-009.php
 */

declare(strict_types=1);
@ini_set( 'memory_limit', '256M' );

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

$passed = 0;
$failed = 0;

function assert_p05_009( bool $cond, string $label ): void {
    global $passed, $failed;
    if ( $cond ) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
}

echo "====================================================================\n";
echo "  P05-PAYMENT-CODE-009: Outbox Fulfillment & Entitlement Grant/Revoke\n";
echo "====================================================================\n\n";

global $wpdb;
$orig_theme   = get_stylesheet();
$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$woo_file     = 'woocommerce/woocommerce.php';
$orig_plugins = get_option( 'active_plugins', [] );
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_secrets = get_option( 'carmilla_payment_secrets', null );
$orig_gates   = get_option( 'carmilla_payment_provider_gates', null );

$user_a = 0;
$prod_id = 0;
$course_id = 0;
$appt_id = 0;
$created_orders = [];

try {
    if ( ! is_plugin_active( $woo_file ) && file_exists( WP_PLUGIN_DIR . '/' . $woo_file ) ) {
        activate_plugin( $woo_file );
    }

    assert_p05_009( class_exists( '\Carmilla\Core\Payment\OutboxFulfillmentService' ), 'OutboxFulfillmentService loaded in Shared Core' );

    if ( ! class_exists( '\Carmilla\Core\Payment\OutboxFulfillmentService' ) ) {
        echo "\nFATAL: OutboxFulfillmentService missing.\n";
        exit( 1 );
    }

    $make_user = static function ( string $login ): int {
        $u = get_user_by( 'login', $login );
        if ( $u ) {
            return (int) $u->ID;
        }
        $uid = wp_create_user( $login, 'Pass009!#2026', $login . '@synthetic.local' );
        ( new WP_User( $uid ) )->set_role( 'customer' );
        return (int) $uid;
    };
    $user_a = $make_user( 'qa009_buyer_a' );

    // Create synthetic paid Woo product + linked cb_course + linked cb_appointment
    $p = new WC_Product_Simple();
    $p->set_name( 'QA009 Paid Course Bundle' );
    $p->set_slug( 'qa009-course-bundle' );
    $p->set_regular_price( '450000' );
    $p->set_status( 'publish' );
    $prod_id = $p->save();

    $course_id = wp_insert_post( [
        'post_type'   => 'cb_course',
        'post_status' => 'publish',
        'post_title'  => 'QA009 Synthetic Paid Course',
    ] );
    update_post_meta( $course_id, 'cb_product_slug', 'qa009-course-bundle' );

    $appt_id = wp_insert_post( [
        'post_type'   => 'cb_appointment',
        'post_status' => 'publish',
        'post_title'  => 'QA009 Synthetic Session',
        'post_author' => $user_a,
    ] );
    update_post_meta( $appt_id, 'cb_user_id', $user_a );

    update_option( 'carmilla_license_claims', [
        'status'     => 'active',
        'site_url'   => get_site_url(),
        'expires_at' => time() + 86400,
        'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce', 'sku_academy', 'sku_clinic_booking' ],
    ] );
    update_option( 'carmilla_payment_secrets', [ 'zarinpal' => [ 'merchant_id' => '00000000-0000-0000-0000-000000000009' ] ], false );
    update_option( 'carmilla_payment_provider_gates', [ 'zarinpal' => [ 'gateStatus' => 'PASSED' ] ], false );

    $run_mode_checks = static function ( string $mode ) use ( $user_a, $prod_id, $course_id, $appt_id, $plugin_file, &$created_orders ) {
        global $wpdb;
        \Carmilla\Core\Payment\PaymentSchemaMigration::drop_tables_for_test();
        delete_option( \Carmilla\Core\Payment\PaymentSchemaMigration::OPTION_VERSION );
        delete_option( \Carmilla\Core\Payment\PaymentSchemaMigration::OPTION_CHECKPOINTS );
        \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test( null );
        \Carmilla\Core\Payment\OutboxFulfillmentService::set_fault_injector_for_test( null );
        delete_user_meta( $user_a, "cb_course_enrolled_{$course_id}" );
        delete_user_meta( $user_a, "cb_course_prog_{$course_id}" );
        delete_user_meta( $user_a, 'carmilla_granted_entitlements' );
        update_post_meta( $appt_id, 'cb_status', 'PENDING' );

        if ( 'theme' === $mode ) {
            if ( is_plugin_active( $plugin_file ) ) deactivate_plugins( $plugin_file, true );
            switch_theme( 'carmilla-theme' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'theme', '0.8.0' );
        } elseif ( 'plugin' === $mode ) {
            if ( ! is_plugin_active( $plugin_file ) ) activate_plugin( $plugin_file, '', false, true );
            switch_theme( 'twentytwentyfour' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
        } else {
            if ( ! is_plugin_active( $plugin_file ) ) activate_plugin( $plugin_file, '', false, true );
            switch_theme( 'carmilla-theme' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'theme', '0.8.0' );
            \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
        }
        \Carmilla_Kernel::resolve_features();
        if ( ! did_action( 'rest_api_init' ) ) {
            do_action( 'rest_api_init' );
        } else {
            \Carmilla\Core\Rest\RestInfrastructure::on_rest_api_init();
        }
        $server = rest_get_server();
        $tables = \Carmilla\Core\Payment\PaymentSchemaMigration::get_table_names();

        $o1 = wc_create_order( [ 'customer_id' => $user_a ] );
        $o1->add_product( wc_get_product( $prod_id ), 1 );
        $o1->update_meta_data( '_carmilla_appointment_id', $appt_id );
        $o1->update_meta_data( '_carmilla_entitlement_features', [ 'academy.core', 'clinic.booking' ] );
        $o1->calculate_totals();
        $o1->update_status( 'pending' );
        $o1->save();
        $created_orders[] = $o1->get_id();

        wp_set_current_user( $user_a );
        $req_c = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_c->set_header( 'content-type', 'application/json' );
        $req_c->set_header( 'Idempotency-Key', 'idem_009_' . $mode );
        $req_c->set_body( wp_json_encode( [ 'orderId' => $o1->get_id(), 'providerId' => 'zarinpal' ] ) );
        $d_c       = $server->dispatch( $req_c )->get_data();
        $intent_id = (string) $d_c['intentId'];
        $token     = (string) $d_c['sessionToken'];
        $amt_irr   = (int) $d_c['amount']['amountIrr'];

        $req_r = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $token . '/redirect' );
        $cb    = $server->dispatch( $req_r )->get_data()['callbackState'];

        // Before verification, course & appointment are NOT granted
        assert_p05_009( ! \Carmilla\Core\Academy\CourseCatalogService::is_course_accessible( $course_id, $user_a ), "{$mode}: Paid course remains locked before verify" );
        assert_p05_009( 'PENDING' === get_post_meta( $appt_id, 'cb_status', true ), "{$mode}: Appointment remains PENDING before verify" );

        // 1. Simulate CRASH right between S2S verify and outbox fulfillment grant!
        \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test(
            static function () use ( $o1, $amt_irr ): array {
                return [
                    'ok'                => true,
                    'providerRef'       => 'ZP_009_' . $o1->get_id(),
                    'verifiedAmountIrr' => $amt_irr,
                    'currency'          => 'IRR',
                ];
            }
        );
        \Carmilla\Core\Payment\OutboxFulfillmentService::set_fault_injector_for_test(
            static function ( string $stage ): void {
                if ( 'after_verify_before_grant' === $stage ) {
                    throw new \RuntimeException( 'Simulated crash between VERIFIED and entitlement grant!' );
                }
            }
        );

        wp_set_current_user( 0 );
        $crashed = false;
        try {
            \Carmilla\Core\Payment\CallbackVerifierService::handle_callback( 'zarinpal', [
                'sessionToken' => $token,
                'Status'       => 'OK',
                'Authority'    => 'AUTH_009',
                'nonce'        => (string) $cb['nonce'],
                'exp'          => (string) $cb['exp'],
                'sig'          => (string) $cb['sig'],
                'format'       => 'json',
            ] );
        } catch ( \RuntimeException $e ) {
            $crashed = true;
        }
        \Carmilla\Core\Payment\OutboxFulfillmentService::set_fault_injector_for_test( null );

        $pending_outbox = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$tables['outbox']}` WHERE intent_id = %s AND effect_type = 'ENTITLEMENT_GRANT' AND status = 'PENDING'", $intent_id ) );
        assert_p05_009( $crashed && 1 === $pending_outbox, "{$mode}: Crash between verify and grant persists PENDING ENTITLEMENT_GRANT in outbox (zero data loss)" );
        assert_p05_009( ! get_user_meta( $user_a, "cb_course_enrolled_{$course_id}", true ), "{$mode}: Entitlement not prematurely granted when crashed before fulfillment" );

        // 2. Outbox worker sweep recovers the PENDING grant cleanly -> course + appointment + entitlement ledger GRANTED!
        $sweep = \Carmilla\Core\Payment\OutboxFulfillmentService::process_pending_outbox( 20 );
        $row_after_grant = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE intent_id = %s", $intent_id ), ARRAY_A );
        $processed_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$tables['outbox']}` WHERE intent_id = %s AND effect_type = 'ENTITLEMENT_GRANT' AND status = 'PROCESSED'", $intent_id ) );
        $ledger_entry    = \Carmilla\Core\Payment\OutboxFulfillmentService::get_user_entitlement( $user_a, $intent_id );

        assert_p05_009( (int) ( $sweep['processed'] ?? 0 ) >= 1 && 1 === $processed_count, "{$mode}: Outbox sweep processes PENDING grant cleanly" );
        assert_p05_009( \Carmilla\Core\Payment\PaymentStateMachine::STATE_DELIVERED === ( $row_after_grant['status'] ?? '' ), "{$mode}: Intent transitions VERIFIED -> DELIVERED after grant" );
        assert_p05_009( \Carmilla\Core\Academy\CourseCatalogService::is_course_accessible( $course_id, $user_a ), "{$mode}: Course entitlement granted cleanly on outbox completion" );
        assert_p05_009( 'CONFIRMED' === get_post_meta( $appt_id, 'cb_status', true ), "{$mode}: Appointment entitlement CONFIRMED cleanly" );
        assert_p05_009( 'GRANTED' === ( $ledger_entry['status'] ?? '' ), "{$mode}: User entitlement ledger records GRANTED" );

        // 3. Re-running outbox sweep produces ZERO duplicate writes
        $sweep2 = \Carmilla\Core\Payment\OutboxFulfillmentService::process_pending_outbox( 20 );
        assert_p05_009( 0 === (int) ( $sweep2['processed'] ?? -1 ), "{$mode}: Re-running outbox sweep executes zero duplicate grants" );

        // 4. Full refund triggers ENTITLEMENT_REVOKE outbox -> revokes course enrollment & appointment!
        $ref_res = \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_refund(
            $intent_id,
            $amt_irr,
            'ref_009_' . $mode,
            'Customer full refund',
            static function (): array {
                return [ 'ok' => true ];
            }
        );
        $revoke_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$tables['outbox']}` WHERE intent_id = %s AND effect_type = 'ENTITLEMENT_REVOKE' AND status = 'PROCESSED'", $intent_id ) );
        $ledger_rev   = \Carmilla\Core\Payment\OutboxFulfillmentService::get_user_entitlement( $user_a, $intent_id );

        assert_p05_009( ! is_wp_error( $ref_res ) && 1 === $revoke_count, "{$mode}: Full refund enqueues and processes ENTITLEMENT_REVOKE outbox" );
        assert_p05_009( ! get_user_meta( $user_a, "cb_course_enrolled_{$course_id}", true ), "{$mode}: Course enrollment revoked on full refund" );
        assert_p05_009( 'CANCELLED' === get_post_meta( $appt_id, 'cb_status', true ), "{$mode}: Appointment revoked (CANCELLED) on full refund" );
        assert_p05_009( 'REVOKED' === ( $ledger_rev['status'] ?? '' ), "{$mode}: User entitlement ledger records REVOKED" );
    };

    foreach ( [ 'theme', 'plugin', 'co-install' ] as $mode ) {
        $run_mode_checks( $mode );
    }

} finally {
    \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test( null );
    \Carmilla\Core\Payment\OutboxFulfillmentService::set_fault_injector_for_test( null );
    foreach ( $created_orders as $oid ) {
        $ord = wc_get_order( $oid );
        if ( $ord ) {
            $ord->delete( true );
        }
    }
    if ( $course_id > 0 ) wp_delete_post( $course_id, true );
    if ( $appt_id > 0 ) wp_delete_post( $appt_id, true );
    if ( $prod_id > 0 && ( $pr = wc_get_product( $prod_id ) ) ) {
        $pr->delete( true );
    }
    if ( $user_a > 0 ) {
        delete_user_meta( $user_a, "cb_course_enrolled_{$course_id}" );
        delete_user_meta( $user_a, "cb_course_prog_{$course_id}" );
        delete_user_meta( $user_a, 'carmilla_granted_entitlements' );
    }
    if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
    if ( null === $orig_secrets ) { delete_option( 'carmilla_payment_secrets' ); } else { update_option( 'carmilla_payment_secrets', $orig_secrets ); }
    if ( null === $orig_gates ) { delete_option( 'carmilla_payment_provider_gates' ); } else { update_option( 'carmilla_payment_provider_gates', $orig_gates ); }
    wp_set_current_user( 0 );
    switch_theme( $orig_theme ?: 'carmilla-theme' );
    if ( is_array( $orig_plugins ) && in_array( $plugin_file, $orig_plugins, true ) && ! is_plugin_active( $plugin_file ) ) {
        activate_plugin( $plugin_file, '', false, true );
    }
    \Carmilla_Kernel::reset_state();
}

echo "\nP05-PAYMENT-CODE-009: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
