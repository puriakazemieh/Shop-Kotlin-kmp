# P05-PAYMENT-CODE-019 — Evidence & Verification Summary

- **Task ID:** `P05-PAYMENT-CODE-019`
- **Title:** `adapter PSP منتخب` (`token/redirect/callback/verify/settle/refund contract tests`)
- **Selected PSP (`ADR-040`):** **`SEP` (Saman Electronic Payment — `sep.shaparak.ir` REST JSON IPG)**
- **Date (UTC):** `2026-12-15`
- **Baseline Commit:** `8c3d9533` (`docs(payment): P05-PAYMENT-ADR-018 select SEP as first Direct PSP and terminal conditions`)
- **Final Status:** `DONE` (`direct_psp` code and contract/acceptance verification complete; remains strictly `DISABLED` by default until customer terminal provisioning & `P05-PAYMENT-GATE-027`)

## Implemented Changes (`wordpress/packages/carmilla-core/`)
1. **[DirectPspProvider.php](../../../wordpress/packages/carmilla-core/inc/Payment/DirectPspProvider.php)**:
   - Token (`request_token`): `POST https://sep.shaparak.ir/onlinepg/onlinepg` (`action="token"`, server `TerminalId`, canonical integer IRR `Amount`, `ResNum = intent_id`, HMAC-signed `RedirectUrl`).
   - Hosted redirect (`build_send_token_url`, `build_post_form_descriptor`): safe HTTPS `.shaparak.ir` redirect URLs (`SendToken?token=...` and `OnlinePG/OnlinePG` form descriptor), zero `TerminalId` exposure.
   - Verification (`verify_payment`): rejects untrusted non-OK `State`/`Status` (`CanceledByUser`/`Status=1`), enforces `ResNum === intent_id` and non-empty `RefNum`, calls S2S `POST /verifyTxnRandomSessionkey/ipg/VerifyTransaction` with `RefNum` + integer `TerminalNumber`, handles both SEP's `OriginalAmount` and historical `OrginalAmount` fields, and automatically invokes S2S `ReverseTransaction` if amount mismatches.
   - Reversal (`reverse_payment`): S2S `POST /verifyTxnRandomSessionkey/ipg/ReverseTransaction`.
2. **[WC_Gateway_Carmilla_DirectPsp.php](../../../wordpress/packages/carmilla-core/inc/Payment/WC_Gateway_Carmilla_DirectPsp.php)**:
   - Capability-driven WooCommerce adapter wired into `CarmillaGatewayBootstrap` (`process_payment` -> `CheckoutSessionService` + `HostedRedirectService` + `SEP SendToken`; `process_refund` -> `ZarinPalRefundWorkflowService` pre-settlement `ReverseTransaction` or fail-safe `MANUAL_REVIEW`).
3. **Core Service Wiring**:
   - `ProviderCapabilityRegistry`: updated `direct_psp` catalog entry (`terminal_id` required secret key, `merchant_key` optional, `refund=false`, `reverse=true`, `default_gate=DISABLED`).
   - `HostedRedirectService`: initiates SEP token (`initiateProvider=true`) and resolves safe `.shaparak.ir` redirect URL.
   - `CallbackVerifierService`: handles SEP callback triggers (missing `Authority`, `CanceledByUser`/`Status=1` failure detection), dispatches S2S `verify_payment`, and auto-reverses on post-verify `ORDER_AMOUNT_MISMATCH` or `VERIFICATION_PERSIST_FAILED` (`uniq_provider_ref`).
   - `ZarinPalRefundWorkflowService`: generalized reverse dispatch + `find_refundable_intent_for_order` for `direct_psp` alongside `zarinpal`.
   - `Carmilla_Kernel` & `CarmillaGatewayBootstrap`: loaded and registered `DirectPspProvider` & `WC_Gateway_Carmilla_DirectPsp`.

## Verification & Checks
| Check | Environment / Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline & Final KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | `BUILD SUCCESSFUL` (both pre-edit and post-edit) |
| PHP Syntax Lint (8 files) | `docker exec test-env-wordpress-test-1 ... php -l` | `0` | Zero syntax errors across all created/edited PHP files |
| `test-direct-psp-sep-019.php` (Plugin Host) | `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-direct-psp-sep-019.php` | `0` | `ALL P05-PAYMENT-CODE-019 TESTS PASSED` (token, redirect, callback, S2S verify, auto-reverse on amount/duplicate conflict, Bank CSV settle, pre-settlement reverse & post-settlement manual review, Woo gateway) |
| `test-direct-psp-sep-019.php` (Theme Host) | `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-direct-psp-sep-019.php` | `0` | `ALL P05-PAYMENT-CODE-019 TESTS PASSED` |
| Phase 05 Regression Suite (`004`, `006`, `007`, `010`, `011`, `014`, `017`, `019`) | `docker exec test-env-wordpress-test-1 php .../tests/<suite>` | `0` | All 8 suites PASSED (`24`, `38`, `38`, `37`, all `011`/`014`/`017`/`019` assertions passed; 0 failures) |
| GitNexus Change Impact | `node .gitnexus/run.cjs detect-changes --scope all --repo .` | `0` | `Risk level: low` (`Changes: 7 files, 16 symbols`) |

## Limitations & Next Prerequisite
- Live SEP HTTP calls in the sandboxed Docker test environment were intercepted via WordPress `pre_http_request` test doubles matching `sep.shaparak.ir` REST JSON contracts (`ADR-040`). Live Shaparak/SEP terminal traffic remains gated on `P05-PAYMENT-GATE-027` (static IP whitelist, eNamad, real terminal ID).

## Rollback Plan
- Revert commit for `P05-PAYMENT-CODE-019` or keep `direct_psp` gate at `DISABLED` (no database schema migrations were introduced by this task).
