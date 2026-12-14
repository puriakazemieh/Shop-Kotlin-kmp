# P05-PAYMENT-CODE-011 — Evidence & Verification Summary

- **Task ID:** `P05-PAYMENT-CODE-011`
- **Title:** `refund/reverse/manual-review workflow زرین‌پال` (`capability حساب واقعی تأیید؛ unsupported fail-safe`)
- **Date (UTC):** `2026-12-14`
- **Baseline Commit:** `9235832a` (`feat(payment): P05-PAYMENT-CODE-010 ZarinPal v4 provider & Woo gateway adapter`)
- **Final Status:** `DONE` (automated & representative Docker WordPress+WooCommerce+MariaDB tests verified across both hosts; live merchant IP whitelist `-62` fallback covered via deterministic HTTP stubbing without real transactions)

## Architecture & Implementation Summary
1. **ZarinPal v4 Reverse API (`ZarinPalProvider::reverse_payment`):**
   - Sends `POST https://(payment|sandbox).zarinpal.com/pg/v4/payment/reverse.json` with `{ merchant_id, authority }`.
   - Returns structured success on HTTP 200 (`code` 100/101) or structured `WP_Error` (`ZARINPAL_REVERSE_FAILED`) surfacing ZarinPal `-62` (`ipWhitelistRequired: true`, `manualReviewFallback: true`).
2. **Capability-Governed Workflow (`ZarinPalRefundWorkflowService`):**
   - `assess_capabilities()` enforces `ProviderCapabilityRegistry::supports('zarinpal', 'reverse' | 'refund' | 'partial_refund')`, full-unrefunded IRR check, `<= 1800` second (30-min) reverse window anchored on earliest `VERIFIED` event (`created_at` fallback), and pre-settlement status (`SETTLED` excluded from reverse).
   - **Fail-safe behavior (`ADR-039 §4.2`, `OD-P05-01`):**
     - By default (`reverse=false, refund=false, partial_refund=false`), partial refunds, expired `>30m` requests, or reverse errors (including `-62` terminal IP whitelist inactive) NEVER fail silently or fabricate an automated payout: all route cleanly under `PaymentLockIdempotencyService::with_intent_lock()` into **`STATE_REFUND_MANUAL_REVIEW`** (`carmilla_payment_refunds.status = 'MANUAL_REVIEW'`, `EVENT_REFUND_MANUAL_QUEUE`, Persian Woo order note).
     - Automated `reverse.json` success transitions intent (`VERIFIED` or `DELIVERED` -> `REVERSED`), sets refund row `'COMPLETED'`, updates `refunded_irr`, logs `EVENT_REVERSED`, marks Woo order `refunded`, and enqueues/processes `ENTITLEMENT_REVOKE` via `OutboxFulfillmentService`.
     - Admin resolution (`resolve_manual_review($refund_id, $admin_user_id, $bank_ref, $note)`) validates bank transfer reference, transitions `REFUND_MANUAL_REVIEW -> PARTIALLY_REFUNDED | REFUNDED`, logs `EVENT_REFUNDED`, records Woo order note, and triggers `ENTITLEMENT_REVOKE` on full refund (with idempotent duplicate handling).
3. **Capability Registry & State Machine Updates:**
   - `ProviderCapabilityRegistry` supports `partial_refund_supported` override alongside `refund_supported` & `reverse_supported` in `carmilla_payment_provider_gates`.
   - `PaymentStateMachine` permits `STATE_DELIVERED -> STATE_REVERSED` for immediate digital deliveries reversed within 30 minutes prior to settlement.
4. **Admin REST & WooCommerce Adapter:**
   - `PaymentRestController` exposes admin-gated endpoints (`manage_options` / `carmilla_manage_settings`):
     - `POST /carmilla/v1/api/admin/payments/refund`
     - `POST /carmilla/v1/api/admin/payments/refunds/{refund_id}/resolve`
     - `GET /carmilla/v1/api/admin/payments/manual-reviews`
   - `WC_Gateway_Carmilla_ZarinPal::process_refund()` routes Woo refunds through `ZarinPalRefundWorkflowService`, returning `true` on automated reverse/refund or queuing `MANUAL_REVIEW` and returning `WP_Error('ZARINPAL_MANUAL_REVIEW_QUEUED')` so Woo never misreports an unexecuted automated payout.

## Changed Files
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/inc/Payment/PaymentStateMachine.php`
- `wordpress/packages/carmilla-core/inc/Payment/ProviderCapabilityRegistry.php`
- `wordpress/packages/carmilla-core/inc/Payment/ZarinPalProvider.php`
- `wordpress/packages/carmilla-core/inc/Payment/ZarinPalRefundWorkflowService.php`
- `wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php`
- `wordpress/packages/carmilla-core/inc/Payment/WC_Gateway_Carmilla_ZarinPal.php`
- `wordpress/packages/carmilla-core/tests/test-zarinpal-refund-reverse-011.php`
- `docs/evidence/P05-PAYMENT-CODE-011/summary.md`
- `docs/tasks/P05-PAYMENT-CODE-011.md`
- `docs/tasks/P05-PAYMENT-OPS-012.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Commands & Verification Results
| Check | Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | `BUILD SUCCESSFUL` |
| PHP Syntax Lint (`php -l`) | `docker exec test-env-wordpress-test-1 sh -c "php -l ..."` (all 8 touched PHP files) | `0` | Zero syntax errors |
| Dual-Host P05-011 Acceptance | `docker exec test-env-wordpress-test-1 sh -c "php .../carmilla-bridge/.../test-zarinpal-refund-reverse-011.php && php .../carmilla-theme/.../test-zarinpal-refund-reverse-011.php"` | `0` | `ALL P05-PAYMENT-CODE-011 TESTS PASSED` on both Plugin & Theme hosts |
| Full P05 Regression Suite (`002`–`011`) | `docker exec test-env-wordpress-test-1 php .../tests/test-*.php` (`test-payment-core-002.php` through `test-zarinpal-refund-reverse-011.php`) | `0` | All 10 suites passed (`0` failures) |
| Packager Suite | `node tools/wordpress-packaging/test-sku-packager.cjs` | `0` | `14 passed, 0 failed` |
| ZIP Packaging Check | `node tools/wordpress-packaging/assemble-sku-zip.cjs` (`theme-commerce`, `plugin-commerce`) | `0` | Verified `ZarinPalRefundWorkflowService.php` present in both ZIPs; temporary `.artifacts/p05-011/` removed |

## Limitations & Security Check
- ZarinPal live production merchant credentials and live bank transfers were NOT executed (`sandbox` + `pre_http_request` stubbing verified protocol/timeout/`-62` fail-safe paths). Enabling `reverse_supported` or `refund_supported` in production remains gated on merchant terminal IP whitelisting & ZarinPal account capability confirmation.
- Zero real secrets, tokens, or customer PII exist in code, tests, or evidence.
