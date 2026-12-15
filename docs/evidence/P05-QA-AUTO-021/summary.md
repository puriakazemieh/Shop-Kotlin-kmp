# P05-QA-AUTO-021 — Three-Host Payment Regression Matrix Report

- **Task ID:** `P05-QA-AUTO-021`
- **Title:** `رگرسیون پرداخت در دو بسته مستقل و نصب هم‌زمان`
- **Date (UTC):** `2026-12-15`
- **Baseline Commit:** `d005fda6` (`feat(payment): P05-PAYMENT-CODE-020 product and platform payment policy router`)
- **Final Status:** `DONE`

## Root-Cause Fix Discovered During Matrix Verification
- **[RestInfrastructure.php](../../../wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php):** `feature_for_route()` previously mapped `/api/admin/payments/*`, `/api/payments/callback/*`, `/api/payments/result`, and `GET /api/payments/sessions/{token}` under `'commerce.core'`, causing `guard_rest_request()` to block authorized post-sale refund/manual-review/reconciliation/CSV-export operations with HTTP `403 FEATURE_DISABLED` whenever new sales (`commerce.core` / `commerce.payment`) were turned off.
- **Surgical Fix:** Exempted authorized post-sale `/api/admin/payments/*` routes (protected strictly by `require_payment_admin()`), in-flight bank callbacks (`/api/payments/callback/*`, `/api/payments/result`), and read-only owner session lookups (`GET /api/payments/sessions/{token}`) from the new-sales feature toggle while keeping all new checkout/order/cart endpoints (`POST /api/payments/sessions`, `POST .../redirect`, `GET /api/payments/methods`, `/api/cart`, `/api/orders`) strictly gated (`403 FEATURE_DISABLED`).

## Three-Host Matrix Results (`test-payment-regression-matrix-021.php`)
| Verification Check | Theme-Only (`carmilla-theme`) | Plugin-Only (`carmilla-bridge` + `twentytwentyfour`) | Co-Install (`carmilla-theme` + `carmilla-bridge`) |
| --- | --- | --- | --- |
| Base SKU locks all payment providers (`zarinpal`, `digipay`, `snapppay`, `direct_psp`) | PASS | PASS | PASS |
| `sku_commerce` opens ONLY Gate-`PASSED` `zarinpal`; unapproved remain `DISABLED` & `403` | PASS | PASS | PASS |
| Tampered client amount ignored (`250000` IRR authoritative total persisted) | PASS | PASS | PASS |
| First callback executes S2S `verify` once & marks order paid | PASS | PASS | PASS |
| Duplicate callback suppressed (`duplicate=true`, `0` redundant S2S calls, `financial_effects=1`) | PASS | PASS | PASS |
| Zero duplicate debit (`uniq_ledger_key` + `WalletService::deduct_funds` guard + outbox single-grant) | PASS | PASS | PASS |
| Turning OFF new sales (`commerce.core=false`, `commerce.payment=false`, `zarinpal=DISABLED`) blocks new checkout (`403`) | PASS | PASS | PASS |
| Non-admin customer remains blocked (`403`) from `/api/admin/payments/refund` when sales OFF | PASS | PASS | PASS |
| Owner still reads existing paid session (`GET /api/payments/sessions/{token}` -> `200`) when sales OFF | PASS | PASS | PASS |
| Authorized admin completes refund -> manual review resolve -> `REFUNDED`, reconciliation, and settlement CSV export when sales OFF | PASS | PASS | PASS |

- **Total Matrix Result:** `P05-QA-AUTO-021 MATRIX SUMMARY: 45 passed, 0 failed` (exit code `0`).

## Full Phase 05 & REST Boundary Regression Suite (WordPress + WooCommerce + MariaDB Docker)
| Suite | Scope Covered | Result | Exit Code |
| --- | --- | --- | --- |
| `test-payment-core-002.php` | Canonical IRR `Money`, state machine, single write path across 3 hosts | `55 passed, 0 failed` | `0` |
| `test-payment-schema-003.php` | 7 payment/wallet tables, unique keys, forward-fix, rollback guard across 3 hosts | `ALL PASSED` | `0` |
| `test-woo-gateway-base-004.php` | SKU vs gate isolation, HPOS/Blocks, single Woo gateway registration across 3 hosts | `24 passed, 0 failed` | `0` |
| `test-checkout-session-005.php` | Cart recalculation, Idempotency-Key, ownership across 3 hosts | `47 passed, 0 failed` | `0` |
| `test-hosted-redirect-006.php` | Hosted redirect, opaque HTTPS `sessionToken`, anti-forged-query across 3 hosts | `38 passed, 0 failed` | `0` |
| `test-callback-verify-007.php` | HMAC callback verification & S2S confirm across 3 hosts | `38 passed, 0 failed` | `0` |
| `test-idempotency-lock-008.php` | Lock contention, duplicate callback/refund, crash recovery | `PASSED` | `0` |
| `test-outbox-fulfillment-009.php` | Outbox grant/revoke & crash recovery | `PASSED` | `0` |
| `test-zarinpal-provider-010.php` | ZarinPal v4 request/StartPay/verify/inquiry across 3 hosts | `37 passed, 0 failed` | `0` |
| `test-zarinpal-refund-reverse-011.php` | ZarinPal reverse/manual-review workflow | `ALL PASSED` | `0` |
| `test-payment-reconciliation-012.php` | Near-real-time recovery & daily mismatch queue | `PASSED` | `0` |
| `test-settlement-ledger-013.php` | Settlement ledger, CSV export/import | `PASSED` | `0` |
| `test-digipay-provider-014.php` | DigiPay UPG OAuth/ticket/verify/deliver/refund | `ALL PASSED` | `0` |
| `test-snapppay-provider-017.php` | SnappPay contractProfile gate, token, verify+30s status+settle, revert/cancel/update | `ALL PASSED` | `0` |
| `test-direct-psp-sep-019.php` | SEP Direct PSP token/redirect/callback/verify+auto-reverse/settle/reverse | `ALL PASSED` | `0` |
| `test-payment-policy-router-020.php` | Physical/live/digital/mixed policy router & Play split enforcement | `ALL PASSED` | `0` |
| `test-payment-regression-matrix-021.php` | 3-host payment matrix & post-sale continuation when new sales OFF | `45 passed, 0 failed` | `0` |
| `test-rest-boundary-009.php` | Shared REST envelope, pagination, JWT, 3-host HTTP parity | `74 passed, 0 failed` | `0` |
| KMP `:core:domain:jvmTest` & `:composeApp:compileKotlinJvm` | KMP domain unit tests & JVM compilation (`GitNexus detect-changes` Risk: `low`) | `BUILD SUCCESSFUL` | `0` |

## Rollback Plan
- Revert commit for `P05-QA-AUTO-021` (no DB schema modifications introduced).
