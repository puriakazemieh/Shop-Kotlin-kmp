# P05-PAYMENT-CODE-020 — Evidence & Verification Summary

- **Task ID:** `P05-PAYMENT-CODE-020`
- **Title:** `Product/Platform Payment Policy Router` (`physical/live/digital/mixed basket rules`)
- **Date (UTC):** `2026-12-15`
- **Baseline Commit:** `f7a3b463` (`feat(payment): P05-PAYMENT-CODE-019 SEP Direct PSP adapter, Woo gateway, and contract tests`)
- **Final Status:** `DONE`

## Implemented Changes
1. **WordPress Shared Core Authoritative Router (`wordpress/packages/carmilla-core/`):**
   - **[PaymentPolicyRouter.php](../../../wordpress/packages/carmilla-core/inc/Payment/PaymentPolicyRouter.php):** Classifies authoritative `WC_Order` line & fee items (`physical`, `live` / 1:1 consultation / `cb_appointment`, `digital` / `cb_course` / `cb_psych_test` / `virtual` / `downloadable`) across `web`, `pwa`, `android_direct`, `android_play`, `ios_appstore`, and `desktop`:
     - `PHYSICAL`: external gateways/BNPL/PSP + COD permitted on all platforms.
     - `LIVE`: external gateways permitted across platforms (`playReviewRequired=true` + `EXTERNAL_WITH_PLAY_LIVE_REVIEW` on `android_play`, `EXTERNAL_WITH_STORE_LIVE_REVIEW` on `ios_appstore`); `cod` blocked (`COD_PHYSICAL_ONLY`).
     - `DIGITAL`: external checkout permitted on `web` / `pwa` / `android_direct` / `desktop`; strictly blocked on `android_play` (`PLAY_BILLING_OR_CONSUMPTION_ONLY`) and `ios_appstore` (`APP_STORE_IAP_OR_CONSUMPTION_ONLY`); `cod` blocked.
     - `MIXED_PHYSICAL_LIVE`: external checkout permitted (`cod` blocked; `playReviewRequired=true` on stores).
     - `MIXED_WITH_DIGITAL`: external checkout permitted on open channels (`web`/`pwa`/`android_direct`/`desktop`); strictly blocked on `android_play` & `ios_appstore` with `SPLIT_REQUIRED` (`MIXED_BASKET_SPLIT_REQUIRED`) returning separated `splitGroups` (`externalEligible` vs `storeBillingOrConsumptionOnly`).
   - **[CheckoutSessionService.php](../../../wordpress/packages/carmilla-core/inc/Payment/CheckoutSessionService.php):** Enforces `PaymentPolicyRouter::evaluate()` server-side against authoritative `WC_Order` items during `create_session()` (rejecting blocked store digital/mixed baskets with HTTP `422 PAYMENT_POLICY_BLOCKED` even when client hints are forged), and annotates/filters `get_methods()` via `apply_to_methods_view()`.
   - **[PaymentRestController.php](../../../wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php):** Forwards `platform`, `basketKind`, and owned `orderId` to `GET /api/payments/methods`, and adds `POST /api/payments/policy/evaluate` with strict order ownership verification (`401`/`403`).
   - **[Carmilla_Kernel.php](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php):** Loads `PaymentPolicyRouter.php` for both Theme & Plugin hosts.
2. **KMP Multiplatform Shared Domain & Network DTO (`core/domain/` + `core/network/`):**
   - **[PaymentPolicyRouter.kt](../../../core/domain/src/commonMain/kotlin/com/kazemieh/domain/payment/PaymentPolicyRouter.kt):** Canonical multiplatform policy model & evaluator (`PaymentItemKind`, `DistributionChannel`, `BasketKind`, `PaymentRouteDecision`, `PaymentProviderKind`, `PaymentPolicyRouter.evaluate`) aligned with WordPress server rules.
   - **[PaymentRequest.kt](../../../core/network/src/commonMain/kotlin/com/kazemieh/network/payment/dto/request/PaymentRequest.kt):** Backward-compatible optional `platform: String? = null` field.

## Verification & Checks
| Check | Environment / Command | Exit Code | Result |
| --- | --- | --- | --- |
| PHP Syntax Lint (5 files) | `docker exec test-env-wordpress-test-1 ... php -l` | `0` | Zero syntax errors across all created/modified PHP files |
| `test-payment-policy-router-020.php` (Plugin Host) | `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-policy-router-020.php` | `0` | `ALL P05-PAYMENT-CODE-020 TESTS PASSED` (19 assertions: physical, live Play review, digital Play/iOS block + anti-tamper, mixed splitGroups, COD, REST methods & policy evaluate ownership) |
| `test-payment-policy-router-020.php` (Theme Host) | `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-payment-policy-router-020.php` | `0` | `ALL P05-PAYMENT-CODE-020 TESTS PASSED` (19 assertions) |
| Checkout Session Regression | `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-checkout-session-005.php` | `0` | `P05-PAYMENT-CODE-005: 47 passed, 0 failed` |
| KMP Unit Tests & JVM/JS Compilation | `./gradlew.bat :core:domain:jvmTest :composeApp:compileKotlinJvm :composeApp:compileKotlinJs` | `0` | `BUILD SUCCESSFUL`; `PaymentPolicyRouterTest`: `5 tests, 0 skipped, 0 failures, 0 errors` |
| GitNexus Change Impact | `node .gitnexus/run.cjs detect-changes --scope all --repo .` | `0` | `Risk level: low` (`Changes: 5 files, 3 symbols`) |

## Limitations & Rollback
- **Limitations:** Play Billing native Android SDK (`BillingClient`) execution belongs to Phase 11 (`P11`); `P05-PAYMENT-CODE-020` implements the deterministic policy router, server enforcement, split groups, and KMP shared rule engine.
- **Rollback Plan:** Revert commit for `P05-PAYMENT-CODE-020` cleanly (no database schema alterations).
