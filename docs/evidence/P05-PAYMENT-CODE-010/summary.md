# P05-PAYMENT-CODE-010 — Verification & Implementation Summary

- **Task:** `P05-PAYMENT-CODE-010` — `ZarinPalProvider` بر اساس مستند جاری
- **ADR Reference:** `docs/architecture/adr/ADR-039-DUAL-HOST-PAYMENT-PLATFORM-AND-PROVIDER-MATRIX.md` (§3, §4.2)
- **Date:** 2026-12-14
- **Baseline:** Commit `1f9904ff`, `./gradlew.bat :composeApp:compileKotlinJvm` (`BUILD SUCCESSFUL`, exit `0`)
- **Host / Environment:** Windows 11 + Docker `test-env-wordpress-test-1` (WordPress `7.1.3`, WooCommerce active, MariaDB `10.6.28`)

## Implemented Changes
1. [`wordpress/packages/carmilla-core/inc/Payment/ZarinPalProvider.php`](../../../wordpress/packages/carmilla-core/inc/Payment/ZarinPalProvider.php):
   - Current ZarinPal v4 protocol (`payment.zarinpal.com` / `sandbox.zarinpal.com`):
     - `request_payment(...)`: sends `POST /pg/v4/payment/request.json` with server `merchant_id` (`carmilla_payment_secrets['zarinpal']['merchant_id']`, never leaked), canonical integer `amount` in `IRR`, explicit `currency: 'IRR'`, signed `callback_url`, and `metadata.order_id`.
     - `build_start_pay_url(string $authority)`: builds `/pg/StartPay/{authority}` URL.
     - `verify_payment(array $intent, string $authority)`: calls `POST /pg/v4/payment/verify.json` with DB-authoritative integer `amount` and `currency: 'IRR'`, accepting codes `100` & `101` with non-empty `ref_id`.
     - `inquire_payment(string $authority)`: calls `POST /pg/v4/payment/inquiry.json` strictly for status/recovery (`VERIFIED`, `PAID`, `IN_BANK`, `FAILED`, `REVERSED`), returning `canSubstituteVerify: false` so `PAID` never substitutes for `verify()`.
2. [`wordpress/packages/carmilla-core/inc/Payment/WC_Gateway_Carmilla_ZarinPal.php`](../../../wordpress/packages/carmilla-core/inc/Payment/WC_Gateway_Carmilla_ZarinPal.php) & [`CarmillaGatewayBootstrap.php`](../../../wordpress/packages/carmilla-core/inc/Payment/CarmillaGatewayBootstrap.php):
   - Added capability-driven WooCommerce gateway adapter extending `AbstractCarmillaWooGateway`, registered via `carmilla_registered_woo_gateways` identically across `theme`, `plugin`, and `co-install` modes.
3. [`HostedRedirectService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/HostedRedirectService.php), [`CallbackVerifierService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php), [`PaymentRestController.php`](../../../wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php), [`RestInfrastructure.php`](../../../wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php), [`Carmilla_Kernel.php`](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php):
   - Wired `HostedRedirectService::issue_hosted_redirect(..., $initiate_provider = true)` to invoke `ZarinPalProvider::request_payment()`, persist `provider_authority`, and emit `StartPay` checkout URL.
   - Delegated `CallbackVerifierService::verify_with_provider('zarinpal', ...)` cleanly to `ZarinPalProvider::verify_payment()`.
   - Added admin-gated `POST /carmilla/v1/api/admin/payments/inquiry` (mapped to `commerce.core` in `RestInfrastructure::feature_for_route()`, blocking non-admins with `403`).
4. [`wordpress/packages/carmilla-core/tests/test-zarinpal-provider-010.php`](../../../wordpress/packages/carmilla-core/tests/test-zarinpal-provider-010.php):
   - Acceptance suite exercising ZarinPal v4 `request.json`, `StartPay`, `inquiry.json` (`PAID` non-substitution check + admin RBAC), `Authority` mismatch rejection, `verify.json` IRR/currency matching, and `WC_Gateway_Carmilla_ZarinPal` across `theme`, `plugin`, and `co-install`.

## Executed Checks & Results
- PHP Syntax Lint (`php -l` inside `test-env-wordpress-test-1` on all modified/new PHP files): exit `0`.
- `test-zarinpal-provider-010.php` from BOTH `carmilla-bridge` and `carmilla-theme` paths: `37 passed, 0 failed` each (exit `0`).
- Full P05 Regression Suite (`test-payment-core-002.php` `55/55`, `003` `26/26`, `004` `24/24`, `005` `47/47`, `006` `38/38`, `007` `38/38`, `008` `40/40`, `009` `43/43`): exit `0`, zero failures.
- Baseline `./gradlew.bat :composeApp:compileKotlinJvm`: exit `0` (`BUILD SUCCESSFUL`).
- Packager Verification: `test-sku-packager.cjs` (`14 passed, 0 failed`, exit `0`) + `assemble-sku-zip.cjs` (`--host theme` & `--host plugin`) confirmed `ZarinPalProvider.php` and `WC_Gateway_Carmilla_ZarinPal.php` packaged in both commerce ZIPs (temp artifacts removed).

## Security & Rollback Notes
- Merchant IDs remain exclusively inside `carmilla_payment_secrets` (`autoload=false`), zero secrets emitted to client responses.
- `inquiry.json` never marks orders paid without S2S `verify.json` + exact IRR amount/currency/authority match.
- **Rollback:** Revert the commit adding `ZarinPalProvider.php`, `WC_Gateway_Carmilla_ZarinPal.php`, and the `RestInfrastructure`/`PaymentRestController`/`CallbackVerifierService`/`HostedRedirectService` wiring.
