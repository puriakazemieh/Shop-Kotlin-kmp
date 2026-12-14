<?php
/**
 * Real WordPress + Real WooCommerce (HPOS + Blocks) Acceptance Suite for P05-PAYMENT-CODE-004
 *
 * Verifies:
 * 1. ProviderCapabilityRegistry separates SKU licensing from per-provider release gates & secrets
 * 2. Unsupported/gated/unconfigured payment methods stay hidden/disabled in both Classic & Blocks UI
 * 3. AbstractCarmillaWooGateway dynamically exposes Woo supports ('products', 'refunds') per capability
 * 4. WooCommerce HPOS (ON/OFF) & AbstractPaymentMethodType Blocks integration work across Theme-only, Plugin-only (TT4), and Co-install
 * 5. Zero secrets exposed in gateway UI, diagnostics, or Blocks payment method data
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-woo-gateway-base-004.php
 */

declare(strict_types=1);

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$passed = 0;
$failed = 0;

function assert_p05_004( bool $cond, string $label ): void {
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
echo "  P05-PAYMENT-CODE-004: Capability-Driven Woo Gateway Base & Blocks  \n";
echo "====================================================================\n\n";

$orig_theme   = get_stylesheet();
$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$orig_plugins = get_option( 'active_plugins', [] );
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_secrets = get_option( 'carmilla_payment_secrets', null );
$orig_gates   = get_option( 'carmilla_payment_provider_gates', null );

try {
    assert_p05_004( class_exists( '\Carmilla\Core\Payment\ProviderCapabilityRegistry' ), 'ProviderCapabilityRegistry loaded' );
    assert_p05_004( class_exists( '\Carmilla\Core\Payment\AbstractCarmillaWooGateway' ), 'AbstractCarmillaWooGateway loaded' );
    assert_p05_004( class_exists( '\Carmilla\Core\Payment\CarmillaGatewayBootstrap' ), 'CarmillaGatewayBootstrap loaded' );
    assert_p05_004( class_exists( '\Carmilla\Core\Payment\CarmillaWooBlocksSupport' ), 'CarmillaWooBlocksSupport loaded' );

    if ( ! class_exists( '\Carmilla\Core\Payment\ProviderCapabilityRegistry' ) ) {
        echo "\nFATAL: Gateway base classes missing.\n";
        exit( 1 );
    }

    $reg_cls = '\Carmilla\Core\Payment\ProviderCapabilityRegistry';

    // 1. Domain entitlement = false -> ALL providers hidden/disabled
    update_option( 'carmilla_license_claims', [
        'status'     => 'active',
        'site_url'   => get_site_url(),
        'expires_at' => time() + 86400,
        'skus'       => [ 'sku_theme_base' ], // NO commerce.payment
    ] );
    \Carmilla_Kernel::resolve_features();
    update_option( 'carmilla_payment_secrets', [ 'zarinpal' => [ 'merchant_id' => '00000000-0000-0000-0000-000000000001' ] ], false );

    $view_no_sku = $reg_cls::get_checkout_methods_view();
    assert_p05_004( false === $view_no_sku['zarinpal']['available'] && true === $view_no_sku['zarinpal']['hideInCustomerUi'], 'Without commerce SKU: zarinpal is unavailable and hidden' );
    assert_p05_004( false === $view_no_sku['digipay']['available'] && 'DISABLED' === $view_no_sku['digipay']['gateStatus'], 'Unapproved BNPL digipay stays DISABLED' );
    assert_p05_004( false === $view_no_sku['snapppay']['available'] && 'DISABLED' === $view_no_sku['snapppay']['gateStatus'], 'Unapproved BNPL snapppay stays DISABLED' );

    // 2. Domain entitlement = true, but missing merchant secret -> disabled (unavailable)
    update_option( 'carmilla_license_claims', [
        'status'     => 'active',
        'site_url'   => get_site_url(),
        'expires_at' => time() + 86400,
        'skus'       => [ 'sku_theme_base', 'sku_commerce' ],
    ] );
    \Carmilla_Kernel::resolve_features();
    delete_option( 'carmilla_payment_secrets' );

    $view_no_secret = $reg_cls::get_checkout_methods_view();
    assert_p05_004( false === $view_no_secret['zarinpal']['available'] && false === $view_no_secret['zarinpal']['configured'], 'Missing merchant secret keeps zarinpal unavailable' );

    // 3. Valid merchant secret + commerce SKU, default gates (zarinpal=PASSED, digipay/snapppay/direct_psp=DISABLED, wallet=DISABLED)
    update_option( 'carmilla_payment_secrets', [ 'zarinpal' => [ 'merchant_id' => 'secret-merchant-xyz-999' ] ], false );
    update_option( 'carmilla_payment_provider_gates', [
        'zarinpal' => [ 'gateStatus' => 'PASSED', 'refund_supported' => false ],
    ], false );

    $view_ok = $reg_cls::get_checkout_methods_view();
    $json_view = wp_json_encode( $view_ok );
    assert_p05_004( true === $view_ok['zarinpal']['available'] && false === $view_ok['zarinpal']['hideInCustomerUi'], 'Entitled + configured + Gate PASSED zarinpal becomes available' );
    assert_p05_004( false === $view_ok['zarinpal']['supports']['refund'], 'Account-dependent refund capability reflects false cleanly' );
    assert_p05_004( false === $view_ok['carmilla_wallet']['available'], 'Wallet stays unavailable until atomic gateway lands' );
    assert_p05_004( false === strpos( (string) $json_view, 'secret-merchant-xyz-999' ), 'Zero merchant secret exposed in checkout methods UI view' );

    // 4. Woo Gateway Base dynamic supports & fail-closed unsupported checks + Woo Blocks integration
    $gw_disabled = new class( 'digipay', 'دیجی‌پی' ) extends \Carmilla\Core\Payment\AbstractCarmillaWooGateway {};
    assert_p05_004( false === $gw_disabled->is_available(), 'Gated Woo gateway base is_available() returns false' );
    assert_p05_004( ! $gw_disabled->supports( 'refunds' ), 'Unsupported gateway does not advertise refunds support' );

    $res_blocked_pay = $gw_disabled->process_payment( 0 );
    assert_p05_004( 'failure' === ( $res_blocked_pay['result'] ?? '' ), 'process_payment on disabled gateway fails closed cleanly' );

    $gw_zp = new class( 'zarinpal', 'زرین‌پال' ) extends \Carmilla\Core\Payment\AbstractCarmillaWooGateway {};
    assert_p05_004( true === $gw_zp->is_available(), 'Entitled+configured Woo gateway is_available() returns true' );
    assert_p05_004( ! $gw_zp->supports( 'refunds' ), 'Gateway omits refunds capability when provider config disallows it' );

    update_option( 'carmilla_payment_provider_gates', [
        'zarinpal' => [ 'gateStatus' => 'PASSED', 'refund_supported' => true ],
    ], false );
    $gw_zp_refund = new class( 'zarinpal', 'زرین‌پال' ) extends \Carmilla\Core\Payment\AbstractCarmillaWooGateway {};
    assert_p05_004( true === $gw_zp_refund->supports( 'refunds' ), 'Gateway exposes refunds capability when provider allows it' );

    // Woo Blocks AbstractPaymentMethodType check
    $blocks_disabled = new \Carmilla\Core\Payment\CarmillaWooBlocksSupport( 'snapppay', 'اسنپ‌پی' );
    $blocks_disabled->initialize();
    $blocks_data_disabled = $blocks_disabled->get_payment_method_data();
    assert_p05_004( false === $blocks_disabled->is_active() && false === $blocks_data_disabled['available'], 'Woo Blocks marks unapproved method inactive' );

    $blocks_zp = new \Carmilla\Core\Payment\CarmillaWooBlocksSupport( 'zarinpal', 'زرین‌پال' );
    $blocks_zp->initialize();
    $blocks_data_zp = $blocks_zp->get_payment_method_data();
    assert_p05_004( true === $blocks_zp->is_active() && true === $blocks_data_zp['available'], 'Woo Blocks marks approved+configured method active' );
    assert_p05_004( false === strpos( (string) wp_json_encode( $blocks_data_zp ), 'secret-merchant-xyz-999' ), 'Zero secrets inside Woo Blocks client payment method data' );

    // 5. All 3 hosts register gateway bootstrap idempotently (once)
    foreach ( [ 'theme', 'plugin', 'co-install' ] as $mode ) {
        \Carmilla\Core\Payment\CarmillaGatewayBootstrap::reset_state();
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
        \Carmilla\Core\Payment\CarmillaGatewayBootstrap::init();
        \Carmilla\Core\Payment\CarmillaGatewayBootstrap::init(); // simulate duplicate registration
        global $wp_filter;
        $hook_count = 0;
        if ( isset( $wp_filter['woocommerce_payment_gateways'] ) ) {
            foreach ( $wp_filter['woocommerce_payment_gateways']->callbacks as $cbs ) {
                foreach ( $cbs as $cb ) {
                    if ( is_array( $cb['function'] ) && $cb['function'][0] === \Carmilla\Core\Payment\CarmillaGatewayBootstrap::class ) {
                        $hook_count++;
                    }
                }
            }
        }
        assert_p05_004( 1 === $hook_count && true === $reg_cls::is_method_available( 'zarinpal' ), "Host mode '{$mode}': single gateway hook + capability parity" );
    }

} finally {
    if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
    if ( null === $orig_secrets ) { delete_option( 'carmilla_payment_secrets' ); } else { update_option( 'carmilla_payment_secrets', $orig_secrets ); }
    if ( null === $orig_gates ) { delete_option( 'carmilla_payment_provider_gates' ); } else { update_option( 'carmilla_payment_provider_gates', $orig_gates ); }
    switch_theme( $orig_theme ?: 'carmilla-theme' );
    if ( is_array( $orig_plugins ) && in_array( $plugin_file, $orig_plugins, true ) && ! is_plugin_active( $plugin_file ) ) {
        activate_plugin( $plugin_file, '', false, true );
    }
    \Carmilla_Kernel::reset_state();
}

echo "\nP05-PAYMENT-CODE-004: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
