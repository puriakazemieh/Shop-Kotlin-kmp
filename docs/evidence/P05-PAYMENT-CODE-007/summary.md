# P05-PAYMENT-CODE-007 — Verification & Implementation Summary

- **Task:** `P05-PAYMENT-CODE-007` — callback recorder و server-to-server verify
- **ADR Reference:** `docs/architecture/adr/ADR-039-DUAL-HOST-PAYMENT-PLATFORM-AND-PROVIDER-MATRIX.md` (§3, §5.3)
- **Date:** 2026-12-14
- **Baseline:** Commit `41d80e28`, `./gradlew.bat :composeApp:compileKotlinJvm` (`BUILD SUCCESSFUL`, exit `0`)
- **Host / Environment:** Windows 11 + Docker `test-env-wordpress-test-1` (WordPress `7.1.3`, WooCommerce active, MariaDB `10.6.28`)

## Implemented Changes
1. [`wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php):
   - `issue_callback_state(string $provider_id, string $session_token, int $ttl_seconds = 900)`: generates server nonce, expiry (`exp`), HMAC-SHA256 signature bound via dedicated non-autoload option `carmilla_payment_callback_hmac_secret` (`autoload=false`), and transient-bound nonce verification.
   - `handle_callback(...)`:
     - Validates `HMAC-SHA256` (`hash_equals`), `exp` expiration (`410`), and transient `nonce` binding (`403`) **prior** to trusting any public callback input.
     - Records `CALLBACK_RECEIVED` in `carmilla_payment_events` and ignores tampered client/callback `status=success`, `amount`, or `cart` params.
     - Performs Server-to-Server (S2S) verification (`verify_with_provider` — ZarinPal v4 JSON `wp_remote_post` + pluggable test double for automated checks) and checks exact match against DB `amount_irr` (`IRR`), `currency = IRR`, `provider_authority` binding, and live `WC_Order` total (`422`/`409` on mismatch, recording `VERIFY_FAILED` with zero order payment or cart side-effects).
     - Advances legal `PaymentStateMachine::assertTransition(..., STATE_VERIFIED)`, persists `provider_ref` (`UNIQUE(provider_id, provider_ref)`), calls `$order->payment_complete($provider_ref)`, logs `EVENT_VERIFIED`, and emits an opaque redirect URL containing **ONLY** `sessionToken`.
2. [`wordpress/packages/carmilla-core/inc/Payment/HostedRedirectService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/HostedRedirectService.php), [`PaymentRestController.php`](../../../wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php), [`Carmilla_Kernel.php`](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php):
   - Included signed `callbackState` inside `issue_hosted_redirect()` output.
   - Registered public callback trigger route `GET|POST /carmilla/v1/api/payments/callback/(?P<provider>[a-zA-Z0-9_-]+)`.
3. [`wordpress/packages/carmilla-core/tests/test-callback-verify-007.php`](../../../wordpress/packages/carmilla-core/tests/test-callback-verify-007.php):
   - End-to-end acceptance suite across `theme`, `plugin`, and `co-install` modes proving forged HMAC, expired state, tampered S2S amount mismatch leave `WC_Order` unpaid and server cart untouched, while genuine S2S verify completes order & redirects with opaque `sessionToken`.

## Executed Checks & Results
- PHP Syntax Lint (`php -l` inside `test-env-wordpress-test-1` on `CallbackVerifierService.php`, `HostedRedirectService.php`, `PaymentRestController.php`): exit `0`.
- `test-callback-verify-007.php` from BOTH `carmilla-bridge` and `carmilla-theme` paths: `38 passed, 0 failed` each (exit `0`).
- Full P05 Regression Run (`test-payment-core-002.php` `55/55`, `test-payment-schema-003.php` `26/26`, `test-woo-gateway-base-004.php` `24/24`, `test-checkout-session-005.php` `47/47`, `test-hosted-redirect-006.php` `38/38`, `test-callback-verify-007.php` `38/38`): exit `0`, zero failures.
- Baseline `./gradlew.bat :composeApp:compileKotlinJvm`: exit `0` (`BUILD SUCCESSFUL`).
- Packager Verification: `test-sku-packager.cjs` (`14 passed, 0 failed`, exit `0`) + `assemble-sku-zip.cjs` for `--host theme` & `--host plugin` verified `CallbackVerifierService.php` in both ZIPs (temp artifacts removed).

## Security & Rollback Notes
- Callback HMAC secret stored strictly server-side (`autoload=false`), zero secrets exposed in REST DTOs or logs.
- Forged public `status=success` or unverified `refId` cannot complete `WC_Order` or mutate server cart.
- **Rollback:** Revert the commit introducing `CallbackVerifierService.php`, the `callback/{provider}` route registration, and the `HostedRedirectService` `callbackState` addition.
