# P05-PAYMENT-MANUAL-015 — External Contract Blocker & Verification Checklist

- **Task ID:** `P05-PAYMENT-MANUAL-015`
- **Title:** `قرارداد زمان deliver/settlement هر SKU دیجی‌پی تأیید شود` (`سند پذیرنده؛ مقدار hardcode نشود`)
- **Owner:** `HUMAN/EXTERNAL`
- **Date (UTC):** `2026-12-14`
- **Baseline Commit:** `cb5fa123` (`feat(payment): P05-PAYMENT-CODE-014 DigiPay UPG provider and gateway adapter`)
- **Status:** `BLOCKED` (awaiting signed/official DigiPay merchant acceptance document — cannot fabricate or hardcode SLA values)

## Technical Readiness Already in Place
- `DigiPayProvider` (`cb5fa123`) implements OAuth2, `/tickets/business`, S2S `/purchases/verify`, `/purchases/deliver`, and `/purchases/refund`.
- `OutboxFulfillmentService::apply_grant()` includes the configurable filter hook `carmilla_digipay_defer_deliver` so SKU-specific `deliver` deferment rules can be bound cleanly to merchant-approved configuration without hardcoding SLA windows in code.
- Provider `digipay` remains `DISABLED` in `ProviderCapabilityRegistry` by default (`ADR-039 §4.2`).

## Missing External Merchant Inputs (Required from Owner / DigiPay Contract)
To unblock and finalize `P05-PAYMENT-MANUAL-015`:
1. **Per-SKU / Product-Class `deliver` Timing Policy:**
   - Digital / immediate access (`academy` courses, `psych.tests`, digital downloads): clarify whether `deliver` runs immediately on `VERIFIED`, after outbox grant (`DELIVERED`), or after cooling window.
   - Live / Scheduled Services (`clinic.booking`, `clinic.consultation`): clarify whether `deliver` triggers at booking confirmation or session attendance/completion.
   - Physical goods (`commerce` physical Woo products): clarify exact delivery trigger (`wc_order` shipped/completed status or tracking issuance) and auto-cancellation/reversal deadline if undelivered.
2. **Settlement Cycle & Fee / Reserve Policy:**
   - Exact DigiPay settlement delay per product/ticket `type` (e.g., `type=0`, `type=5` BNPL/credit), fee percentage/cap, and reserve/holdback rules for `SettlementLedgerService`.
3. **Refund / Cancellation Window:**
   - Cutoff window before/after `deliver` (`purchases/refund` eligibility vs portal cancellation).

## Baseline Check
| Check | Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | `BUILD SUCCESSFUL` |

## Unblock Procedure
Once the signed DigiPay merchant schedule / contract matrix is attached under `docs/evidence/P05-PAYMENT-MANUAL-015/` (redacting any private keys or customer PII), record a merchant SLA JSON/YAML config option (no hardcoded numbers), mark `P05-PAYMENT-MANUAL-015` `DONE`, and proceed to `P05-PAYMENT-DISC-016`.
