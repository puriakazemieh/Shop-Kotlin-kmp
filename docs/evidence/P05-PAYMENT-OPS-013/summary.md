# P05-PAYMENT-OPS-013 — Evidence & Verification Summary

- **Task ID:** `P05-PAYMENT-OPS-013`
- **Title:** `settlement ledger/dashboard/CSV fallback` (`gross/fee/reserve/net/date جدا`)
- **Date (UTC):** `2026-12-14`
- **Baseline Commit:** `af6fc21d` (`feat(payment): P05-PAYMENT-OPS-012 near-realtime recovery and daily reconciliation`)
- **Final Status:** `DONE` (verified in real Docker WordPress + WooCommerce + MariaDB across Plugin & Theme hosts)

## Architecture & Implementation Summary
1. **Shared Settlement Ledger Service (`SettlementLedgerService`):**
   - Uses `wp_carmilla_payment_settlements` (`gross_irr`, `fee_irr`, `reserve_irr`, `net_irr`, `status`, `settled_at`, `UNIQUE uniq_intent_batch`) with distributed locking (`PaymentLockIdempotencyService::with_intent_lock()`).
   - `record_settlement()` computes `net = gross - fee - reserve` via canonical integer minor-unit `Money` / `SettlementRecord`, enforces `fee >= 0, reserve >= 0, fee + reserve <= gross`, records idempotent `(intent_id, batch_id)` rows, transitions eligible intents to `STATE_SETTLED`, and logs `EVENT_SETTLED`.
   - `query_ledger()` returns paginated rows separating `grossIrr`, `feeIrr`, `reserveIrr`, `netIrr`, Toman equivalents, `settledDate` (`Y-m-d`), and `settledAt`, alongside period `summary`, `dailyBreakdown`, and `providerBreakdown`.
   - `export_csv()` outputs formula-safe UTF-8 CSV (`settlement_id,intent_id,order_id,provider_id,batch_id,gross_irr,fee_irr,reserve_irr,net_irr,status,settled_date,settled_at`).
   - `import_csv()` provides bank/provider settlement CSV fallback import matching by `intent_id` / `provider_ref` / `provider_authority` / `order_id`, rejecting gross/net arithmetic drift and surfacing discrepancies cleanly into `PaymentReconciliationService::upsert_mismatch()` (`SETTLEMENT_CSV_MISMATCH` / `SETTLEMENT_CSV_MISSING_INTENT`).
2. **Admin REST API (`PaymentRestController`):**
   - Gated behind `require_payment_admin` (`manage_options` / `carmilla_manage_settings`):
     - `GET  /carmilla/v1/api/admin/payments/settlements`
     - `POST /carmilla/v1/api/admin/payments/settlements`
     - `GET  /carmilla/v1/api/admin/payments/settlements/export`
     - `POST /carmilla/v1/api/admin/payments/settlements/import-csv`
3. **Shared WP-Admin Settlement Dashboard & CSV Fallback (`AdminSettingsPage` & `Carmilla_Kernel`):**
   - Renders separated KPI totals (`Gross`, `Fee`, `Reserve`, `Net`), responsive `.carmilla-table-scroll` ledger table with separate batch/amounts/status/date columns, signed `admin_post_carmilla_settlement_csv_export` download link, and nonce-protected `admin_post_carmilla_settlement_csv_import` form cleanly across Theme-only, Plugin-only, and Co-install hosts.

## Changed Files
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/inc/Payment/SettlementLedgerService.php`
- `wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php`
- `wordpress/packages/carmilla-core/inc/Settings/AdminSettingsPage.php`
- `wordpress/packages/carmilla-core/tests/test-settlement-ledger-013.php`
- `docs/evidence/P05-PAYMENT-OPS-013/summary.md`
- `docs/tasks/P05-PAYMENT-OPS-013.md`
- `docs/tasks/P05-PAYMENT-CODE-014.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Commands & Verification Results
| Check | Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | `BUILD SUCCESSFUL` |
| PHP Syntax Lint (`php -l`) | `docker exec test-env-wordpress-test-1 sh -c "php -l ..."` (all 5 PHP files) | `0` | Zero syntax errors |
| Dual-Host P05-013 Acceptance | `docker exec test-env-wordpress-test-1 sh -c "php .../carmilla-bridge/.../test-settlement-ledger-013.php && php .../carmilla-theme/.../test-settlement-ledger-013.php"` | `0` | `ALL P05-PAYMENT-OPS-013 TESTS PASSED` on Plugin & Theme hosts |
| Full P05 Regression Suite (`002`–`013`) | `docker exec test-env-wordpress-test-1 php .../tests/test-*.php` (12 files) | `0` | All 12 suites passed (`0` failures) |
| Packager Suite | `node tools/wordpress-packaging/test-sku-packager.cjs` | `0` | `14 passed, 0 failed` |
| ZIP Packaging Check | `node tools/wordpress-packaging/assemble-sku-zip.cjs` (`theme-commerce`, `plugin-commerce`) | `0` | Verified `SettlementLedgerService.php` present in both ZIPs; temporary `.artifacts/p05-013/` removed |

## Limitations & Security Check
- Admin dashboard rendering and CSV handlers were verified programmatically inside the WordPress Docker runtime under `administrator` and `customer` capability checks; interactive desktop/mobile browser screenshot inspection was not captured separately.
- Zero live bank settlement files, secrets, or customer PII are stored in repository or evidence.
