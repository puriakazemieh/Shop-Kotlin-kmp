# P05-PAYMENT-ADR-018 — Evidence & Decision Summary

- **Task ID:** `P05-PAYMENT-ADR-018`
- **Title:** `PSP مستقیم اول و شرایط terminal مشتری انتخاب شود` (`SEP/PEC یا PSP دیگر بر مبنای قرارداد جاری`)
- **Date (UTC):** `2026-12-15`
- **Baseline Commit:** `93343050` (`feat(payment): P05-PAYMENT-CODE-017 SnappPay BNPL provider and contractProfile gate`)
- **Final Status:** `DONE` (`BOTH / Owner-delegated architectural choice`, overridable before `P05-PAYMENT-GATE-027`; production/live `direct_psp` stays `DISABLED` until terminal prerequisites are met)

## Decision Summary
- **Chosen Direct PSP:** **`SEP` (Saman Electronic Payment — `sep.shaparak.ir` JSON REST IPG)** over `PEC` (`pec.shaparak.ir` SOAP/WSDL) because `SEP` runs natively over WordPress `wp_remote_post` without requiring `ext-soap` on customer hosts while providing atomic `GetToken`, `VerifyTransaction` (`OriginalAmount` IRR verification), and `ReverseTransaction`.
- **ADR Deliverable:** [ADR-040-FIRST-DIRECT-PSP-SEP-SELECTION.md](../../architecture/adr/ADR-040-FIRST-DIRECT-PSP-SEP-SELECTION.md)
- **Customer Terminal Conditions Documented:**
  1. Valid eNamad + approved Shaparak/SEP merchant terminal contract.
  2. Static server outbound IP whitelisted for SEP `VerifyTransaction` / `ReverseTransaction`.
  3. Exact HTTPS callback domain allowlisted on SEP terminal.
  4. `terminal_id` / merchant keys stored exclusively server-side (`carmilla_payment_secrets['direct_psp']`, `autoload=false`).
  5. Daily reconciliation & Shaparak Bank CSV settlement fallback enabled (`SettlementLedgerService`).

## Baseline & Hygiene Verification
| Check | Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | `BUILD SUCCESSFUL` |

## Limitations & Owner Override Path
- Live SEP `TerminalId` and static-IP terminal provisioning remain customer-side prerequisites enforced by `P05-PAYMENT-GATE-027`.
- If the owner prefers Parsian (`PEC`) before `P05-PAYMENT-GATE-027`, only the `direct_psp` adapter implementation in `P05-PAYMENT-CODE-019` changes without affecting core ledger or WooCommerce integration.
