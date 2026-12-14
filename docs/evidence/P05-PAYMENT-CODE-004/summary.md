# Evidence: P05-PAYMENT-CODE-004

- **Date:** 2026-12-14T13:00:00+03:30
- **Task:** `P05-PAYMENT-CODE-004` — Woo gateway base با HPOS/Blocks و capability-driven UI
- **Baseline Commit:** `1f09d917`
- **Status:** `DONE`

## Summary of Implementation
Implemented the shared capability-driven WooCommerce Gateway Base and Checkout Blocks support under `wordpress/packages/carmilla-core/inc/Payment/`:
1. **`ProviderCapabilityRegistry.php`**:
   - Orthogonally checks **Domain Entitlement** (`CapabilityResolver::is_feature_active('commerce.payment')` / `'commerce.wallet'`), **Per-Provider Release Gate** (`carmilla_payment_provider_gates`), **Server Secret Presence** (`carmilla_payment_secrets`), and per-operation capability matrix (`create`, `verify`, `query`, `reverse`, `refund`, `partial_refund`, `deliver`, `settlement`).
   - Enforces `supports()` fail-closed when domain entitlement or release gate is inactive so disabled/gated methods (`digipay`, `snapppay`, `direct_psp`, `carmilla_wallet`) never advertise unsupported operations like `refunds`.
   - Never exposes raw merchant secrets or credentials in `get_checkout_methods_view()`.
2. **`AbstractCarmillaWooGateway.php`**:
   - Shared `WC_Payment_Gateway` base class (lazily loaded when `WC_Payment_Gateway` is present, zero fatals when Woo is inactive).
   - `is_available()` strictly gates availability on `ProviderCapabilityRegistry::is_method_available()`; unsupported methods stay hidden/disabled and fail closed in `process_payment()` / `process_refund()`.
   - Dynamically constructs `$this->supports` (`['products']` or `['products', 'refunds']`) per provider capability.
3. **`CarmillaWooBlocksSupport.php`**:
   - Shared WooCommerce Blocks `AbstractPaymentMethodType` integration exposing secret-free capability flags (`available`, `gateStatus`, `disabledReason`, `supports`).
4. **`CarmillaGatewayBootstrap.php`** & **`Carmilla_Kernel.php`**:
   - Registered behind `SchemaRunner::register_checkpoint('payment_gateway_base_init')` for singular hook registration across `Theme-only`, `Plugin-only`, and `Co-install` while preserving `WooCompat::register_gateways()` and legacy wallet safety guards untouched.

## Verification Commands & Results (All Exit `0` After Final Edit)
1. Baseline `./gradlew.bat :composeApp:compileKotlinJvm` -> `BUILD SUCCESSFUL in 25s` (exit `0`).
2. Initial failing characterization test `test-woo-gateway-base-004.php` -> exit `1` (`Gateway base classes missing.`); intermediate run caught real capability leak (`digipay` advertising `refunds` when `DISABLED`), fixed in `ProviderCapabilityRegistry::supports()`.
3. PHP syntax lint (`php -l`) on all 4 new PHP files -> `0` syntax errors.
4. `test-woo-gateway-base-004.php` (Plugin & Theme copy paths) -> **`P05-PAYMENT-CODE-004: 24 passed, 0 failed.`**
5. `smoke-wallet-gateway-disabled.php` & `smoke-wallet-service-disabled.php` -> **`PASS`** on both.
6. `test-woo-hpos-blocks-015.php` -> **`Total: 14 | Passed: 14 | Failed: 0`**.
7. `node tools/wordpress-packaging/test-sku-packager.cjs` -> **`14 passed, 0 failed.`**
8. Verified all 4 gateway base files are included in both `theme-commerce.zip` and `plugin-commerce.zip`.

## Next Step
- `P05-PAYMENT-CODE-005` (checkout session endpoint با cart recalculation) transitioned to `READY` in `docs/tasks.md` and `docs/tasks/P05-PAYMENT-CODE-005.md`.
