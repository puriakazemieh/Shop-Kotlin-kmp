# P05-PAYMENT-GATE-024 — Gate هسته پرداخت و زرین‌پال (Theme، Plugin و Co-install)

- **Task ID:** `P05-PAYMENT-GATE-024`
- **Date:** `2026-12-20`
- **Baseline Commit:** `f24b4044` (`fix(payment-security): close legacy bridge payment bypass and harden log/URL redaction (P05-SECURITY-SEC-023)`)
- **Gate Decision:** **`PASS`** (Payment Core + ZarinPal across both independent hosts and co-install)
- **Deferred Independent Provider Gates:** `P05-PAYMENT-GATE-025` (DigiPay — blocked on external merchant contract `P05-PAYMENT-MANUAL-015`), `P05-PAYMENT-GATE-026` (SnappPay), and `P05-PAYMENT-GATE-027` (Direct PSP SEP) remain `TODO` / `DEFERRED` and **MUST remain `DISABLED` and unadvertised** in customer UI, REST, and SKU sales claims until each passes its own independent Gate.

---

## 1. Gate Criteria Matrix & Evidence Traceability

| Gate Criterion | Verified Implementation & Evidence | Status |
| --- | --- | --- |
| **مبلغ (Authoritative IRR Amount)** | `Money` integer minor units (IRR/IRT); `CheckoutSessionService::recalculate_order_money()` ignores client-supplied amounts across `theme`, `plugin`, and `co-install`. Evidence: [P05-QA-AUTO-021](../P05-QA-AUTO-021/summary.md) (`45/45`), [P05-SECURITY-SEC-023](../P05-SECURITY-SEC-023/summary.md) (`42/42`). | **PASS** |
| **Verify (S2S & Anti-Replay)** | `CallbackVerifierService` enforces HMAC-SHA256 (`hash_equals`), nonce, expiry, saved `provider_authority`, `PaymentLockIdempotencyService` per-intent lock, duplicate suppression (`financial_effects=1`), and MariaDB `uniq_provider_ref` cross-order replay guard (`409 PROVIDER_REF_REPLAY`). Legacy `/api/payment/request` & `/api/payment/verify` routed through Shared Core / fail-closed `403`. Evidence: [P05-QA-MANUAL-022](../P05-QA-MANUAL-022/summary.md) (real `sandbox.zarinpal.com` ref `8664801`), [P05-SECURITY-SEC-023](../P05-SECURITY-SEC-023/summary.md). | **PASS** |
| **Reconciliation (Retry & Mismatch Queue)** | `PaymentReconciliationService` 5-minute near-real-time recovery via `recover_pending_via_s2s()`, daily Woo CRUD mismatch check (`wp_carmilla_payment_mismatches`), transient transport deferral (`retryDeferredCount`), and post-sale continuity when new sales are OFF. Evidence: [P05-PAYMENT-OPS-012](../P05-PAYMENT-OPS-012/summary.md), [P05-QA-AUTO-021](../P05-QA-AUTO-021/summary.md). | **PASS** |
| **Refund / Reverse / Manual-Review** | `ZarinPalRefundWorkflowService` enforces capability flags, 30-min reverse window, `-62` IP-whitelist fail-safe queuing to `STATE_REFUND_MANUAL_REVIEW`, Woo `process_refund()` integration, admin resolve -> `REFUNDED`, and `ENTITLEMENT_REVOKE`. Live full refund verified on synthetic order `#122253` (`300,000 IRR`). Evidence: [P05-PAYMENT-CODE-011](../P05-PAYMENT-CODE-011/summary.md), [P05-QA-MANUAL-022](../P05-QA-MANUAL-022/summary.md). | **PASS** |
| **Rollback & Schema Safety** | `PaymentSchemaMigration` enforces forward-fix & rollback guard across all 3 hosts; commits `021`/`022`/`023` introduce zero destructive DB migrations and document direct commit rollback. Evidence: [P05-QA-AUTO-021](../P05-QA-AUTO-021/summary.md) (`test-payment-schema-003.php`), [P05-SECURITY-SEC-023](../P05-SECURITY-SEC-023/summary.md). | **PASS** |
| **Two Independent Hosts & Co-install** | Verified identically across **Theme-only** (`carmilla-theme`), **Plugin-only** (`carmilla-bridge` + `twentytwentyfour`), and **Co-install** (`carmilla-theme` + `carmilla-bridge`), including Classic & Checkout Blocks live browser QA. Evidence: [P05-QA-AUTO-021](../P05-QA-AUTO-021/summary.md), [P05-QA-MANUAL-022](../P05-QA-MANUAL-022/summary.md). | **PASS** |
| **Unapproved Providers Hidden & Zero Client Secrets** | `digipay`, `snapppay`, and `direct_psp` default to `gateStatus = 'DISABLED'` (`403 PROVIDER_UNAVAILABLE`, hidden in Classic/Blocks/REST). Zero merchant keys in KMP (`core/**`, `feature/**`, `composeApp/**`), `0` open Sev0/Sev1, `LogLevel.NONE`, non-autoload secrets, `cleartextTrafficPermitted="false"`. Evidence: [P05-SECURITY-SEC-023](../P05-SECURITY-SEC-023/summary.md), [P05-QA-MANUAL-022](../P05-QA-MANUAL-022/summary.md). | **PASS** |

---

## 2. Verification Commands & Exit Codes

| Command | Result | Exit Code |
| --- | --- | --- |
| `./gradlew.bat :composeApp:compileKotlinJvm` (Gate 024 baseline on `f24b4044`) | `BUILD SUCCESSFUL in 34s` (`234 actionable tasks: 30 executed, 204 up-to-date`) | `0` |
| Prior exact-HEAD (`f24b4044`) PHP Docker suites: `test-payment-security-sec-023.php`, `test-payment-regression-matrix-021.php`, `test-rest-boundary-009.php` | `42/42`, `45/45`, `74/74` passed | `0` |
| Prior exact-HEAD (`f24b4044`) KMP suites: `:core:common:jvmTest`, `:core:network:jvmTest`, `:composeApp:jvmTest` (`HostedRedirectOpaqueSessionTest`), `:composeApp:compileKotlinJs` | `BUILD SUCCESSFUL` (`303 actionable tasks`) | `0` |

---

## 3. Product / SKU Boundary Compliance (`INDEPENDENT_PRODUCTS_SPEC_FA.md` & `ADR-006`)
- `sku_theme_base` and `sku_plugin_base` without `sku_commerce` lock all payment providers and hide them from UI/REST.
- `sku_commerce` enables **only** Gate-`PASSED` `zarinpal`; DigiPay, SnappPay, and SEP remain strictly gated off until their independent merchant contracts, sandboxes, and Gates (`025`–`027`) pass.
- No production payments, credentials, PII, or live deployments were executed.

## 4. Rollback Notes
- Documentation-only Gate record; reverting this commit re-opens `P05-PAYMENT-GATE-024` and the Phase 05 Gate decision without modifying application code or database schema.
