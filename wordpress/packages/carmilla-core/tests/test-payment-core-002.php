<?php
/**
 * Real WordPress Acceptance & Characterization Suite for P05-PAYMENT-CODE-002
 *
 * Verifies:
 * 1. Money integer IRR minor-unit arithmetic, IRR <-> IRT conversions & rounding modes (HALF_UP, DOWN, HALF_EVEN)
 * 2. PaymentStateMachine strict transitions and rejection of illegal transitions
 * 3. Domain models (PaymentIntent, PaymentEvent, PaymentRefund, SettlementRecord, PaymentEntitlementEffect)
 * 4. Single shared write path & zero duplicate financial effect across Theme-only, Plugin-only (TT4), and Co-install
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-core-002.php
 */

declare(strict_types=1);

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$passed = 0;
$failed = 0;

function assert_p05_002( bool $cond, string $label ): void {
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
echo "  P05-PAYMENT-CODE-002: Shared Core Payment Models & State Machine  \n";
echo "====================================================================\n\n";

$orig_theme   = get_stylesheet();
$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$orig_plugins = get_option( 'active_plugins', [] );

try {
    // Gate 0: Shared Core classes loaded cleanly
    assert_p05_002( class_exists( '\Carmilla\Core\Payment\Money' ), 'Money class loaded in Shared Core' );
    assert_p05_002( class_exists( '\Carmilla\Core\Payment\PaymentStateMachine' ), 'PaymentStateMachine loaded in Shared Core' );
    assert_p05_002( class_exists( '\Carmilla\Core\Payment\PaymentIntent' ), 'PaymentIntent loaded in Shared Core' );
    assert_p05_002( class_exists( '\Carmilla\Core\Payment\PaymentEvent' ), 'PaymentEvent loaded in Shared Core' );
    assert_p05_002( class_exists( '\Carmilla\Core\Payment\PaymentRefund' ), 'PaymentRefund loaded in Shared Core' );
    assert_p05_002( class_exists( '\Carmilla\Core\Payment\SettlementRecord' ), 'SettlementRecord loaded in Shared Core' );
    assert_p05_002( class_exists( '\Carmilla\Core\Payment\PaymentEntitlementEffect' ), 'PaymentEntitlementEffect loaded in Shared Core' );
    assert_p05_002( class_exists( '\Carmilla\Core\Payment\PaymentCoreService' ), 'PaymentCoreService loaded in Shared Core' );

    if ( ! class_exists( '\Carmilla\Core\Payment\Money' ) || ! class_exists( '\Carmilla\Core\Payment\PaymentCoreService' ) ) {
        echo "\nFATAL: Core Payment classes missing.\n";
        exit( 1 );
    }

    // -------------------------------------------------------------------------
    // Group 1: Money Integer Minor Units (IRR / IRT) & Rounding
    // -------------------------------------------------------------------------
    $m_irr = \Carmilla\Core\Payment\Money::fromRial( 150000 );
    $m_irt = \Carmilla\Core\Payment\Money::fromToman( 15000 );
    assert_p05_002( $m_irr->toRial() === 150000, 'fromRial keeps exact 150000 IRR' );
    assert_p05_002( $m_irt->toRial() === 150000, 'fromToman(15000) converts to 150000 IRR' );
    assert_p05_002( $m_irr->equals( $m_irt ), '150000 IRR equals 15000 IRT' );

    $odd_half_even = \Carmilla\Core\Payment\Money::fromRial( 125 ); // 12.5 IRT
    $odd_next_half = \Carmilla\Core\Payment\Money::fromRial( 135 ); // 13.5 IRT
    assert_p05_002( $odd_half_even->toTomanRemainderRial() === 5, '125 IRR has 5 IRR remainder' );
    assert_p05_002( $odd_half_even->toTomanRounded( \Carmilla\Core\Payment\Money::ROUND_HALF_UP ) === 13, '125 IRR -> 13 IRT with ROUND_HALF_UP' );
    assert_p05_002( $odd_half_even->toTomanRounded( \Carmilla\Core\Payment\Money::ROUND_DOWN ) === 12, '125 IRR -> 12 IRT with ROUND_DOWN' );
    assert_p05_002( $odd_half_even->toTomanRounded( \Carmilla\Core\Payment\Money::ROUND_HALF_EVEN ) === 12, '125 IRR -> 12 IRT (even) with ROUND_HALF_EVEN' );
    assert_p05_002( $odd_next_half->toTomanRounded( \Carmilla\Core\Payment\Money::ROUND_HALF_EVEN ) === 14, '135 IRR -> 14 IRT (even) with ROUND_HALF_EVEN' );

    $fee = $m_irr->multiplyBasisPoints( 250, \Carmilla\Core\Payment\Money::ROUND_HALF_UP ); // 2.5% of 150000 = 3750 IRR
    assert_p05_002( $fee->toRial() === 3750, 'multiplyBasisPoints(250) calculates exact integer fee 3750 IRR' );
    assert_p05_002( $m_irr->subtract( $fee )->toRial() === 146250, 'subtract returns net 146250 IRR' );

    $threw_underflow = false;
    try {
        $fee->subtract( $m_irr );
    } catch ( \InvalidArgumentException $e ) {
        $threw_underflow = true;
    }
    assert_p05_002( $threw_underflow, 'Negative subtraction underflow throws InvalidArgumentException' );

    // -------------------------------------------------------------------------
    // Group 2: State Machine Transitions
    // -------------------------------------------------------------------------
    assert_p05_002( \Carmilla\Core\Payment\PaymentStateMachine::canTransition( 'CREATED', 'PENDING_REDIRECT' ), 'CREATED -> PENDING_REDIRECT allowed' );
    assert_p05_002( \Carmilla\Core\Payment\PaymentStateMachine::canTransition( 'PENDING_REDIRECT', 'VERIFIED' ), 'PENDING_REDIRECT -> VERIFIED allowed' );
    assert_p05_002( \Carmilla\Core\Payment\PaymentStateMachine::canTransition( 'VERIFIED', 'DELIVERED' ), 'VERIFIED -> DELIVERED allowed' );
    assert_p05_002( \Carmilla\Core\Payment\PaymentStateMachine::canTransition( 'DELIVERED', 'SETTLED' ), 'DELIVERED -> SETTLED allowed' );
    assert_p05_002( ! \Carmilla\Core\Payment\PaymentStateMachine::canTransition( 'SETTLED', 'PENDING_REDIRECT' ), 'SETTLED -> PENDING_REDIRECT denied' );
    assert_p05_002( ! \Carmilla\Core\Payment\PaymentStateMachine::canTransition( 'FAILED', 'VERIFIED' ), 'FAILED -> VERIFIED denied' );

    // -------------------------------------------------------------------------
    // Group 3: Host Parity (Theme-only, Plugin-only TT4, Co-install) + Zero Duplicates
    // -------------------------------------------------------------------------
    $run_host_scenario = static function ( string $label, string $expected_mode ) {
        \Carmilla\Core\Payment\PaymentCoreService::reset_state();
        $svc = \Carmilla\Core\Payment\PaymentCoreService::instance();

        $c1 = $svc->createIntent( [
            'orderId'        => 501,
            'userId'         => 11,
            'providerId'     => 'zarinpal',
            'amount'         => \Carmilla\Core\Payment\Money::fromToman( 25000 ),
            'idempotencyKey' => 'idem-p05-002-' . $expected_mode,
        ] );
        assert_p05_002( ! empty( $c1['ok'] ) && false === $c1['duplicate'] && $c1['intent']->getAmount()->toRial() === 250000, "{$label}: First createIntent stores 250000 IRR" );
        assert_p05_002( $c1['intent']->getHostMode() === $expected_mode, "{$label}: Intent hostMode matches '{$expected_mode}'" );

        // Replay exact same idempotencyKey -> zero duplicate intent/event
        $c2 = $svc->createIntent( [
            'orderId'        => 501,
            'userId'         => 11,
            'providerId'     => 'zarinpal',
            'amount'         => \Carmilla\Core\Payment\Money::fromToman( 25000 ),
            'idempotencyKey' => 'idem-p05-002-' . $expected_mode,
        ] );
        assert_p05_002( ! empty( $c2['ok'] ) && true === $c2['duplicate'] && $c2['intent']->getIntentId() === $c1['intent']->getIntentId(), "{$label}: Duplicate idempotencyKey returns existing intent" );
        assert_p05_002( 1 === $svc->countIntents(), "{$label}: Intent table count remains 1 (zero duplicate)" );

        $svc->markPendingRedirect( $c1['intent']->getIntentId(), 'ZP-AUTH-100' );

        // Amount mismatch rejected fail-closed
        $bad_verify = $svc->applyVerification( $c1['intent']->getIntentId(), 'ZP-AUTH-100', 'REF-999', \Carmilla\Core\Payment\Money::fromRial( 1000 ) );
        assert_p05_002( empty( $bad_verify['ok'] ) && 'AMOUNT_MISMATCH' === ( $bad_verify['code'] ?? '' ), "{$label}: Mismatched callback IRR amount rejected" );

        // Matching verification -> VERIFIED (once), duplicate callback -> idempotent no-op
        $v1 = $svc->applyVerification( $c1['intent']->getIntentId(), 'ZP-AUTH-100', 'REF-100', \Carmilla\Core\Payment\Money::fromRial( 250000 ) );
        $v2 = $svc->applyVerification( $c1['intent']->getIntentId(), 'ZP-AUTH-100', 'REF-100', \Carmilla\Core\Payment\Money::fromRial( 250000 ) );
        assert_p05_002( ! empty( $v1['ok'] ) && false === $v1['duplicate'] && 'VERIFIED' === $v1['intent']->getStatus(), "{$label}: Verification advances to VERIFIED" );
        assert_p05_002( ! empty( $v2['ok'] ) && true === $v2['duplicate'] && 1 === $svc->getFinancialEffectCount( $c1['intent']->getIntentId() ), "{$label}: Duplicate callback produces zero extra financial effect" );

        // Deliver + Entitlement + Settlement + Refund models
        $del = $svc->recordDeliveryAndEntitlement( $c1['intent']->getIntentId(), [ 'commerce.core', 'academy.core' ], 'ent-' . $expected_mode );
        assert_p05_002( ! empty( $del['ok'] ) && 'GRANTED' === $del['entitlement']->getStatus(), "{$label}: Entitlement effect GRANTED recorded" );

        $stl = $svc->recordSettlement( $c1['intent']->getIntentId(), \Carmilla\Core\Payment\Money::fromRial( 5000 ), \Carmilla\Core\Payment\Money::fromRial( 0 ), 'batch-001' );
        assert_p05_002( ! empty( $stl['ok'] ) && 245000 === $stl['settlement']->getNetAmount()->toRial(), "{$label}: Settlement net amount = 245000 IRR" );

        $ref = $svc->recordRefund( $c1['intent']->getIntentId(), \Carmilla\Core\Payment\Money::fromRial( 50000 ), 'partial refund', 'refund-key-1' );
        $ref_dup = $svc->recordRefund( $c1['intent']->getIntentId(), \Carmilla\Core\Payment\Money::fromRial( 50000 ), 'partial refund', 'refund-key-1' );
        assert_p05_002( ! empty( $ref['ok'] ) && 'PARTIALLY_REFUNDED' === $ref['intent']->getStatus() && true === $ref_dup['duplicate'], "{$label}: Refund idempotent & status PARTIALLY_REFUNDED" );
    };

    // Host Mode 1: Standalone Theme
    if ( is_plugin_active( $plugin_file ) ) {
        deactivate_plugins( $plugin_file, true );
    }
    switch_theme( 'carmilla-theme' );
    \Carmilla_Kernel::reset_state();
    \Carmilla_Kernel::boot( 'theme', '0.8.0' );
    $run_host_scenario( 'Theme-Only', 'theme' );

    // Host Mode 2: Standalone Plugin on Twenty Twenty-Four
    activate_plugin( $plugin_file, '', false, true );
    switch_theme( 'twentytwentyfour' );
    \Carmilla_Kernel::reset_state();
    \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
    $run_host_scenario( 'Plugin-Only(TT4)', 'plugin' );

    // Host Mode 3: Co-install
    switch_theme( 'carmilla-theme' );
    \Carmilla_Kernel::reset_state();
    \Carmilla_Kernel::boot( 'theme', '0.8.0' );
    \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
    $run_host_scenario( 'Co-Install', 'co-install' );

} finally {
    switch_theme( $orig_theme ?: 'carmilla-theme' );
    if ( is_array( $orig_plugins ) && in_array( $plugin_file, $orig_plugins, true ) && ! is_plugin_active( $plugin_file ) ) {
        activate_plugin( $plugin_file, '', false, true );
    }
    \Carmilla_Kernel::reset_state();
}

echo "\nP05-PAYMENT-CODE-002: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
