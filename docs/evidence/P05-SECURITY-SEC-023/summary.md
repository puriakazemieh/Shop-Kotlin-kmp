# P05-SECURITY-SEC-023 — Independent Payment Security Audit (Threat / Replay / Secret / Log)

- **Task ID:** `P05-SECURITY-SEC-023`
- **Date:** 2026-12-20
- **Baseline HEAD:** `577e14e5`
- **Hosts Verified:** WordPress Theme-only (`carmilla-theme`), Plugin-only (`carmilla-bridge`), Co-install (`carmilla-theme` + `carmilla-bridge`), KMP Shared Core (`:core:common`, `:core:network`, `:composeApp` JVM/JS).
- **Overall Result:** **PASS — 0 open Sev0 / Sev1 findings; 0 client-side merchant secrets.**

---

## 1. Threat Model & Vulnerabilities Found / Fixed

### 1.1 [Sev1 — FIXED] Legacy `CB_Payment_Controller` Bypass & Unauthenticated Order Griefing DoS
- **Location:** `wordpress/carmilla-bridge/includes/class-cb-payment-controller.php` (`POST /carmilla/v1/api/payment/request`, `GET /carmilla/v1/api/payment/verify`)
- **Pre-fix Risk:**
  1. `/api/payment/request` bypassed `CheckoutSessionService`, `HostedRedirectService`, `ProviderCapabilityRegistry`, `PaymentPolicyRouter`, `Idempotency-Key`, and the `carmilla_payment_intents` ledger. Orders evaluating `<= 0` immediately executed `$order->payment_complete()` and returned `status=success`.
  2. `/api/payment/verify` had `permission_callback => '__return_true'`, had **no HMAC signature, no nonce, no expiration, no per-intent lock (`PaymentLockIdempotencyService`), and no cross-order `uniq_provider_ref` replay protection**. Any unauthenticated caller could send `GET /carmilla/v1/api/payment/verify?order=<id>&Status=NOK` to fail arbitrary unpaid customer `WC_Order`s (DoS / order griefing), and the redirect emitted client-trusted `status=success|failed` flags instead of an opaque `sessionToken`.
- **Fix Implemented:**
  - `CB_Payment_Controller::request_payment()` now fails closed (`503`) if Shared Core classes are absent, enforces explicit `orderId > 0`, and routes every request through `CheckoutSessionService::create_session()` and `HostedRedirectService::issue_hosted_redirect(..., true)` — enforcing user ownership, SKU/capability gates, `ProviderCapabilityRegistry`, `PaymentPolicyRouter`, server-recalculated IRR totals (no `<= 0` shortcut), `Idempotency-Key`, and HMAC-signed callback state while preserving `{ paymentUrl }` DTO compatibility for `PaymentApiImpl`.
  - `CB_Payment_Controller::verify_payment()` now fails closed with HTTP `403` (`INVALID_CALLBACK_STATE`) when `sessionToken`, `nonce`, `exp`, or `sig` are omitted (zero `WC_Order` status mutation on untrusted GET probes), and delegates valid signed state strictly through `CallbackVerifierService::handle_callback()` with opaque `?sessionToken=...` redirects.

### 1.2 [Hardening — FIXED] KMP Checkout URL & Log Redaction Parameter Coverage
- **Locations:**
  - `core/common/src/commonMain/kotlin/com/kazemieh/common/PaymentEventBus.kt` (`PaymentRedirectLinkParser.isSafeExternalCheckoutUrl`)
  - `core/common/src/commonMain/kotlin/com/kazemieh/common/Log.kt` (`String.redactedForLog`)
- **Pre-fix Gap:** Added TDD negative assertions (`PaymentSecurityAuditTest`) showed `isSafeExternalCheckoutUrl` only blocked `merchant_id=` and `client_secret=`, while `redactedForLog()` did not scrub gateway credential keys (`merchant_id`, `merchant_key`, `client_secret`, `terminal_id`, `session_token`, `access_token`, `refresh_token`, `api_key`, `private_key`, `signature`, `sig=`, `nonce=`).
- **Fix Implemented:** Extended `isSafeExternalCheckoutUrl` to reject `terminal_id=`, `merchant_key=`, `access_token=`, `api_key=`, `private_key=`, and `password=`, and expanded `SENSITIVE_LOG_REGEX` in `Log.kt` cleanly without breaking non-secret prose.

---

## 2. Independent Control Verification Summary

| Control Domain | Verified Mechanism | Outcome |
|---|---|---|
| **Auth & BOLA / IDOR** | Unauthenticated calls to `/api/payments/sessions`, `/api/payment/request`, `/api/payments/policy/evaluate` (`orderId`) return `401`; cross-user access returns `403`; non-admins rejected `403` on all `/api/admin/payments/*` routes. | **PASS** |
| **Callback Signature & Anti-Replay** | `CallbackVerifierService` verifies HMAC-SHA256 (`hash_equals`), transient-bound nonce, expiry, saved `provider_authority`, `PaymentLockIdempotencyService` per-intent lease/SQL lock, duplicate suppression (`duplicate: true` with 0 extra S2S calls), and MariaDB `UNIQUE` `uniq_provider_ref` cross-order replay prevention (`409 PROVIDER_REF_REPLAY`). | **PASS** |
| **Amount & Order Authority** | Server recalculates IRR via `CheckoutSessionService::recalculate_order_money`; callback S2S amount/currency mismatch rejected (`422`); opaque `/api/payments/result` ignores forged `status=success&amount=1&cart=clear&paid=true`. | **PASS** |
| **Zero Client Merchant Secrets** | Static scan across `core/**`, `feature/**`, `composeApp/**` confirms `0` occurrences of `cb_zarinpal_merchant`, `carmilla_payment_secrets`, or PSP/BNPL merchant secrets; canary REST sweep confirms zero secret leakage across `/client-manifest`, `/api/payments/methods`, `/sessions`, `/redirect`, `/result`, `/api/payment/request`. `carmilla_payment_secrets`, `carmilla_payment_callback_hmac_secret`, and `carmilla_payment_schema_version` confirmed non-autoload (`off`). | **PASS** |
| **Transport & Logging Boundaries** | `clientHttpLogLevel = LogLevel.NONE` (`ClientLoggingPolicy.kt`), `network_security_config.xml` sets `cleartextTrafficPermitted="false"`, `BearerScopePlugin` strips `Authorization` off unapproved origins, zero `error_log`/`var_dump`/`print_r` in `carmilla-core/inc/Payment/**`, zero wildcard `Access-Control-Allow-Origin: *` in `CB_Plugin`. | **PASS** |
| **3-Host Co-Install Parity** | Security assertions verified identically on `plugin` (`twentytwentyfour + carmilla-bridge`), `co-install` (`carmilla-theme + carmilla-bridge`), and `theme` (`carmilla-theme` alone). | **PASS** |

---

## 3. Executed Checks & Exit Codes (Post-Final-Edit)

| Command | Scope | Result | Exit Code |
|---|---|---|---|
| `docker exec test-env-wordpress-test-1 php -l /var/www/html/wp-content/plugins/carmilla-bridge/includes/class-cb-payment-controller.php` | Updated PHP REST facade syntax | Clean (`No syntax errors detected`) | `0` |
| `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-security-sec-023.php` | Threat, BOLA, replay, legacy Sev1 closure, secret canary, 3-host parity | **42 passed, 0 failed** | `0` |
| `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-regression-matrix-021.php` | Full 3-host payment regression & post-sale refund/settlement matrix | **45 passed, 0 failed** | `0` |
| `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-rest-boundary-009.php` | REST envelope, JWT auth & 3-host HTTP parity | **74 passed, 0 failed** | `0` |
| `./gradlew.bat :core:common:jvmTest :core:network:jvmTest :composeApp:jvmTest --tests "com.kazemieh.common.*" --tests "com.kazemieh.network.*" --tests "com.kazemieh.shop.HostedRedirectOpaqueSessionTest" :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --rerun-tasks` | KMP `PaymentSecurityAuditTest`, `ClientLoggingPolicyTest`, `HostedRedirectOpaqueSessionTest`, JVM & JS compilation | **BUILD SUCCESSFUL** (303 actionable tasks executed) | `0` |
| `node .gitnexus/run.cjs detect-changes --scope all --repo .` | Graph impact on modified symbols (`CB_Payment_Controller`, `PaymentRedirectLinkParser`, `redactedForLog`) | **3 files, 3 symbols, Risk: low** | `0` |

---

## 4. Rollback Notes
- All changes are surgical and confined to `CB_Payment_Controller`, `PaymentEventBus.kt`, `Log.kt`, and additive unit/integration test files; reverting the commit restores prior state with zero DB schema changes.
