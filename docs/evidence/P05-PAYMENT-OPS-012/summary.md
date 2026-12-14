# P05-PAYMENT-OPS-012 — Evidence & Verification Summary

- **Task ID:** `P05-PAYMENT-OPS-012`
- **Title:** `retry و reconciliation نزدیک‌زمان/روزانه` (`pending recovery؛ mismatch queue؛ no silent loss`)
- **Date (UTC):** `2026-12-14`
- **Baseline Commit:** `8ff32835` (`feat(payment): P05-PAYMENT-CODE-011 ZarinPal reverse and manual-review refund workflow`)
- **Final Status:** `DONE` (verified in real Docker WordPress + WooCommerce + MariaDB across both hosts using deterministic `pre_http_request` gateway stubs; no production transactions executed)

## Architecture & Implementation Summary
1. **Shared Near-Real-Time & Daily Reconciliation Engine (`PaymentReconciliationService`):**
   - Registered once per request via `Carmilla_Kernel::init_core()` (`SchemaRunner::register_checkpoint('payment_reconciliation_init')`), scheduling `carmilla_payment_near_realtime_reconcile` every 5 minutes (`carmilla_every_5_minutes`) and `carmilla_payment_daily_reconcile` daily via singular `wp_next_scheduled` checks (safe in Theme-only, Plugin-only, and Co-install modes).
   - Guarded against concurrent workers using distributed leases (`reconcile_near_rt`, `reconcile_daily`) in `PaymentLockIdempotencyService`.
   - **Near-real-time pass (`run_near_realtime_reconciliation`):**
     - Scans `CREATED`, `PENDING_REDIRECT`, `AUTHORIZED` intents; calls `ZarinPalProvider::inquire_payment()`; when gateway returns `PAID` or `VERIFIED`, invokes **`CallbackVerifierService::recover_pending_via_s2s()`** (never trusts inquiry status alone without S2S `verify.json`, amount/currency match, and `WC_Order` total check).
     - Preserves transient transport failures (`retryDeferredCount`) for future cron retries so pending payments never suffer silent loss.
     - Detects `WC_Order` paid locally when gateway says `FAILED`/`REVERSED` or lacks authority, queuing `CRITICAL` mismatches.
     - Repairs crash-interrupted `VERIFIED` intents via `PaymentLockIdempotencyService::recover_intent()`, runs `OutboxFulfillmentService::process_pending_outbox()`, and surfaces any `DEAD_LETTER` outbox jobs into the mismatch queue.
   - **Daily reconciliation pass (`run_daily_reconciliation`):**
     - Cross-checks paid/refunded intents in window against WooCommerce CRUD (`wc_get_order`, `wc_get_orders`, HPOS-safe, zero direct SQL on order tables): detects missing orders, IRR amount mismatches (`Money`), unpaid `WC_Order` on verified intent, unrefunded `WC_Order` after full refund/reverse, orphan paid Carmilla `WC_Order`s without verified intents, and stuck `PENDING` refund rows (`>15m`).
2. **Persistent Mismatch Queue (`wp_carmilla_payment_mismatches`) & S2S Recovery Reuse:**
   - Idempotent `upsert_mismatch()` keyed by `mismatch_key` preserves `RESOLVED` records cleanly; `list_mismatches()` and `resolve_mismatch()` support admin triage without changing `PaymentSchemaMigration::CURRENT_VERSION` (`1.0.0`).
   - Extracted shared `CallbackVerifierService::finalize_verified_s2s()` so normal callback verification and S2S recovery execute identical validation, event logging, order completion, and outbox fulfillment logic.
3. **Admin REST API (`PaymentRestController`):**
   - Gated by `require_payment_admin` (`manage_options` / `carmilla_manage_settings`):
     - `GET /carmilla/v1/api/admin/payments/reconciliation/status`
     - `POST /carmilla/v1/api/admin/payments/reconciliation/run`
     - `GET /carmilla/v1/api/admin/payments/mismatches`
     - `POST /carmilla/v1/api/admin/payments/mismatches/{mismatch_key}/resolve`

## Changed Files
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php`
- `wordpress/packages/carmilla-core/inc/Payment/PaymentReconciliationService.php`
- `wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php`
- `wordpress/packages/carmilla-core/tests/test-payment-reconciliation-012.php`
- `docs/evidence/P05-PAYMENT-OPS-012/summary.md`
- `docs/tasks/P05-PAYMENT-OPS-012.md`
- `docs/tasks/P05-PAYMENT-OPS-013.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Commands & Verification Results
| Check | Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | `BUILD SUCCESSFUL` |
| PHP Syntax Lint (`php -l`) | `docker exec test-env-wordpress-test-1 sh -c "php -l ..."` (all 5 touched PHP files) | `0` | Zero syntax errors |
| Dual-Host P05-012 Acceptance | `docker exec test-env-wordpress-test-1 sh -c "php .../carmilla-bridge/.../test-payment-reconciliation-012.php && php .../carmilla-theme/.../test-payment-reconciliation-012.php"` | `0` | `ALL P05-PAYMENT-OPS-012 TESTS PASSED` on both Plugin & Theme hosts |
| Full P05 Regression Suite (`002`–`012`) | `docker exec test-env-wordpress-test-1 php .../tests/test-*.php` (11 files) | `0` | All 11 suites passed (`0` failures) |
| Packager Suite | `node tools/wordpress-packaging/test-sku-packager.cjs` | `0` | `14 passed, 0 failed` |
| ZIP Packaging Check | `node tools/wordpress-packaging/assemble-sku-zip.cjs` (`theme-commerce`, `plugin-commerce`) | `0` | Verified `PaymentReconciliationService.php` present in both ZIPs; temporary `.artifacts/p05-012/` removed |

## Limitations & Security Check
- Gateway network calls (`inquiry.json`, `verify.json`) were validated via deterministic `pre_http_request` stubs rather than live ZarinPal production traffic; hosting WP-Cron vs external system crontab execution remains governed by deployment environment (`HealthChecker::check_wp_cron`).
- Zero secrets, tokens, or customer PII exist in source code, tests, or evidence.
