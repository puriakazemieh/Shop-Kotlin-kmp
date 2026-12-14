# Evidence: P05-PAYMENT-ADR-001

- **Date:** 2026-12-14T12:20:00+03:30
- **Task:** `P05-PAYMENT-ADR-001` — قرارداد پرداخت مشترک دو میزبان و ماتریس قابلیت provider
- **Baseline HEAD:** `592b3f1d`
- **Status:** `DONE` (Architecture Decision Record + Codebase Baseline Audit)

## Summary of Work & Baseline Audit
Audited existing payment, wallet, commerce, settings, and client code across both repositories (`kmp-shop` and `ShopServer`) to ground the canonical Phase 05 payment contract:
1. Identified numbering collision and pre-ADR-006 drift in `docs/architecture/adr/ADR-007-PAYMENT-INFRASTRUCTURE.md` (which targeted only Bridge `CB_Payment_Controller` and raw deep links without Theme parity, integer minor units, idempotency ledger, BNPL `deliver`/settlement, or provider capability separation). Marked it **Superseded** and published **[ADR-039](../../architecture/adr/ADR-039-DUAL-HOST-PAYMENT-PLATFORM-AND-PROVIDER-MATRIX.md)**.
2. Audited live repository files:
   - `wordpress/carmilla-bridge/includes/class-cb-payment-controller.php` (`CB_Payment_Controller` routes only inside Plugin, `float` order totals, zero idempotency table or S2S refund/query/deliver)
   - `wordpress/carmilla-theme/inc/class-theme-host-adapter.php` (missing shared payment routes in Theme standalone mode)
   - `wordpress/packages/carmilla-core/inc/Payment/WalletService.php` & `WC_Gateway_Carmilla_Wallet.php` (`add_funds`/`deduct_funds` intentionally disabled until atomic ledger)
   - `wordpress/packages/carmilla-core/inc/Commerce/CartOrderRestController.php` & `EntitlementSchema.php` & `SettingsService.php`
   - `core/network/src/commonMain/kotlin/com/kazemieh/network/payment/PaymentApiImpl.kt` & `core/common/src/commonMain/kotlin/com/kazemieh/common/PaymentEventBus.kt`
   - `ShopServer` (`PaymentController.kt` & `PaymentService.kt`) for `SPRING` vs `WORDPRESS` boundary alignment.

## Acceptance Criteria Verification
1. **Operation Ownership & API Table (`create`/`verify`/`query`/`reverse`/`refund`/`deliver`/`settlement`):** Complete across `Theme-only`, `Plugin-only`, `Co-install`, `WooCommerce`, `KMP Client`, and `SPRING` boundary in ADR-039 §3.
2. **Separation of Domain Licensing (`SKU` / `CapabilityResolver`) vs Provider Capability Matrix (`ProviderRegistry`):** Explicitly decoupled in ADR-039 §4 with independent per-provider release gates (`zarinpal`, `carmilla_wallet`, `digipay`, `snapppay`, `direct_psp`) and fail-safe disabled/manual-review rules.
3. **Zero Merchant Secret in UI & Client:** Enforced in ADR-039 §5 (`carmilla_payment_secrets` strictly server-side; zero secrets in `/client-manifest`, `HealthChecker::get_diagnostics()`, Theme Mods, HTML templates, or KMP builds; hosted HTTPS checkout + opaque `sessionToken`).
4. **Open Decisions Explicitly Owner-Tracked:** Logged `OD-P05-01`..`OD-P05-04` mapped to `P05-PAYMENT-CODE-011`, `P05-PAYMENT-MANUAL-015`, `P05-PAYMENT-DISC-016`, `P05-PAYMENT-ADR-018`.

## Verification Commands & Checks
- Verified all ADR-referenced files exist cleanly on disk, confirmed zero secrets/credentials in ADR/evidence files, checked `git diff --check` (clean), and verified `node .gitnexus/run.cjs detect-changes --scope all --repo .`.
- No code/runtime/migration behavior changed (`ADR` document scope only).

## Next Queue Step
- `P05-PAYMENT-CODE-002` (Payment Core مشترک Theme و Plugin با مسیر نوشتن واحد + IRR/IRT integer minor units) transitions to `READY` in `docs/tasks.md` and `docs/tasks/P05-PAYMENT-CODE-002.md` for the next turn.
