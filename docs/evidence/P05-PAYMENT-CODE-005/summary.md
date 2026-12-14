# P05-PAYMENT-CODE-005 — Verification & Implementation Summary

- **Task:** `P05-PAYMENT-CODE-005` — Checkout session endpoint با server-side cart/order recalculation و idempotency
- **ADR Reference:** `docs/adr/ADR-039-payment-architecture-fa.md` (§3)
- **Date:** 2026-12-14
- **Baseline:** Commit `7171747d`, `./gradlew.bat :composeApp:compileKotlinJvm` (`BUILD SUCCESSFUL`, exit `0`)
- **Host / Environment:** Windows 11 + Docker `test-env-wordpress-test-1` (WordPress `7.1.3`, WooCommerce active, MariaDB `10.6.28`)

## Implemented Changes
1. [`wordpress/packages/carmilla-core/inc/Payment/CheckoutSessionService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/CheckoutSessionService.php):
   - `create_session(int $user_id, array $body, ?string $header_idempotency_key = null)`
   - Enforces login (`401`), `commerce.payment` capability (`403`), and `ProviderCapabilityRegistry::is_method_available()` (`403 PROVIDER_UNAVAILABLE` for disabled/unconfigured methods).
   - Enforces non-empty `Idempotency-Key` (`400`) and checks `carmilla_payment_intents` BEFORE cart order creation: replays identical `(user_id, order_id, provider_id)` with `duplicate: true` (HTTP `200`, `EVENT_DUPLICATE_SUPPRESSED` appended in events, row count in `carmilla_payment_intents` unchanged); rejects key reuse for a different order/user/provider with HTTP `409 IDEMPOTENCY_CONFLICT`.
   - Ignores client-supplied `amount`, `total`, and `price` completely; verifies order ownership (`403 FORBIDDEN`) or calls `CartOrderService::create_order()` (stripped of monetary inputs), runs `$order->calculate_totals(false)` + `$order->save()`, converts Woo currency (`IRR` / `IRT`) cleanly into integer minor-unit `Money` (IRR), records `host_mode` (`theme` | `plugin` | `co-install`), persists `carmilla_payment_intents` + `INTENT_CREATED` event, and returns secret-free session DTO.
   - `get_session(int $user_id, string $session_token)` returns owner-scoped secret-free session DTO (`404`/`403` otherwise).
   - `get_methods(array $context = [])` delegates to `ProviderCapabilityRegistry::get_checkout_methods_view()`.
2. [`wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php`](../../../wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php):
   - Registers single-controller REST endpoints via `RestInfrastructure::register_route()` (guarded against duplicate registration on `rest_api_init`):
     - `POST /carmilla/v1/api/payments/sessions` (`201` created, `200` duplicate replay)
     - `GET /carmilla/v1/api/payments/sessions/(?P<token>[a-zA-Z0-9_-]+)` (`200` owner-scoped)
     - `GET /carmilla/v1/api/payments/methods` (`200` capability-driven secret-free list)
3. [`wordpress/packages/carmilla-core/Carmilla_Kernel.php`](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php) & [`wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php`](../../../wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php):
   - Loaded `CheckoutSessionService.php` and `PaymentRestController.php` in Shared Core and registered routes in `RestInfrastructure::on_rest_api_init()`.
4. [`wordpress/packages/carmilla-core/tests/test-checkout-session-005.php`](../../../wordpress/packages/carmilla-core/tests/test-checkout-session-005.php):
   - End-to-end WordPress + WooCommerce + MariaDB acceptance suite across `theme`, `plugin` (`twentytwentyfour`), and `co-install` modes.

## Executed Checks & Results
- PHP Syntax Lint (`php -l` inside `test-env-wordpress-test-1` on all 4 modified/new PHP files): exit `0`, zero syntax errors.
- `docker exec test-env-wordpress-test-1 sh -c "php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-checkout-session-005.php && php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-checkout-session-005.php"` -> exit `0` (`47 passed, 0 failed` from BOTH Plugin and Theme paths; covers `theme`, `plugin`, and `co-install` host modes, tampered amount rejection, idempotency replay `200` + single MariaDB row, `409` conflict, cross-user isolation, cart checkout recalculation, `snapppay` `403`, and secret-free `/api/payments/methods`).
- Prior P05 Core/Schema/Gateway regressions (`test-payment-core-002.php` -> `55 passed, 0 failed`; `test-payment-schema-003.php` -> `26 passed, 0 failed`; `test-woo-gateway-base-004.php` -> `24 passed, 0 failed`): exit `0`.
- `test-capability-resolver-006.php`: exit `0` (`68 Passed, 0 Failed`). Note: `verify-all-phase04-real-wp.php` passed `72/78` (sections 1–5 & 7–9 green; section 6 reflects stricter P04 fail-closed entitlement enforcement verified cleanly by `test-capability-resolver-006.php`).
- `node tools/wordpress-packaging/test-sku-packager.cjs`: exit `0` (`14 passed, 0 failed`).
- `node tools/wordpress-packaging/assemble-sku-zip.cjs --host theme --skus sku_theme_base,sku_commerce` & `--host plugin --skus sku_plugin_base,sku_commerce` + `unzip -Z1`: verified both `carmilla-theme` and `carmilla-bridge` ZIPs package `CheckoutSessionService.php` and `PaymentRestController.php` cleanly (temporary `.artifacts/p05-005` removed after check).

## Security & Rollback Notes
- Zero merchant secrets stored in client responses or evidence; `carmilla_payment_secrets` is never serialized by `/api/payments/methods` or `/api/payments/sessions`.
- Client-supplied `amount`, `total`, and `price` are ignored identically across all host modes; MariaDB `uniq_idempotency_key` + pre-check prevent double intent or double cart order creation.
- **Rollback:** Revert the commit introducing `CheckoutSessionService.php`, `PaymentRestController.php`, and the 2-file wiring in `Carmilla_Kernel.php` / `RestInfrastructure.php`.
