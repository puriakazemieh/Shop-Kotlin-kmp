<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Both hosts can bundle this module. The first compatible copy owns the classes.
if ( ! class_exists( '\Carmilla\Core\Commerce\CartOrderService', false ) ) {
    require_once dirname( __DIR__ ) . '/Catalog/CatalogService.php';
    require_once dirname( __DIR__ ) . '/Catalog/CatalogRestController.php';
    require_once dirname( __DIR__ ) . '/Commerce/CartOrderService.php';
    require_once dirname( __DIR__ ) . '/Commerce/CartOrderRestController.php';
    require_once dirname( __DIR__ ) . '/Payment/Money.php';
    require_once dirname( __DIR__ ) . '/Payment/PaymentStateMachine.php';
    require_once dirname( __DIR__ ) . '/Payment/PaymentModels.php';
    require_once dirname( __DIR__ ) . '/Payment/PaymentCoreService.php';
    require_once dirname( __DIR__ ) . '/Payment/PaymentSchemaMigration.php';
    require_once dirname( __DIR__ ) . '/Payment/ProviderCapabilityRegistry.php';
    require_once dirname( __DIR__ ) . '/Payment/ZarinPalProvider.php';
    require_once dirname( __DIR__ ) . '/Payment/DigiPayProvider.php';
    require_once dirname( __DIR__ ) . '/Payment/SnappPayProvider.php';
    require_once dirname( __DIR__ ) . '/Payment/DirectPspProvider.php';
    require_once dirname( __DIR__ ) . '/Payment/PaymentPolicyRouter.php';
    require_once dirname( __DIR__ ) . '/Payment/ZarinPalRefundWorkflowService.php';
    require_once dirname( __DIR__ ) . '/Payment/PaymentReconciliationService.php';
    require_once dirname( __DIR__ ) . '/Payment/SettlementLedgerService.php';
    require_once dirname( __DIR__ ) . '/Payment/CarmillaGatewayBootstrap.php';
    require_once dirname( __DIR__ ) . '/Payment/HostedRedirectService.php';
    require_once dirname( __DIR__ ) . '/Payment/PaymentLockIdempotencyService.php';
    require_once dirname( __DIR__ ) . '/Payment/OutboxFulfillmentService.php';
    require_once dirname( __DIR__ ) . '/Payment/CallbackVerifierService.php';
    require_once dirname( __DIR__ ) . '/Payment/CheckoutSessionService.php';
    require_once dirname( __DIR__ ) . '/Payment/PaymentRestController.php';
    \Carmilla\Core\Payment\CarmillaGatewayBootstrap::ensure_gateway_classes();
}
