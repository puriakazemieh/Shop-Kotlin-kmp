# ADR-040: First Direct PSP Selection (`SEP` — Saman Electronic Payment) & Merchant Terminal Conditions

- **Status:** Accepted (Owner-delegated architectural baseline per `P05-PAYMENT-ADR-018`; live activation remains strictly gated on customer terminal provisioning & `P05-PAYMENT-GATE-027`)
- **Date:** 2026-12-15
- **Task:** `P05-PAYMENT-ADR-018` (`OD-P05-04` in `ADR-039 §7`)
- **Aligns With:** [ADR-039](ADR-039-DUAL-HOST-PAYMENT-PLATFORM-AND-PROVIDER-MATRIX.md), [INDEPENDENT_PRODUCTS_SPEC_FA](../../INDEPENDENT_PRODUCTS_SPEC_FA.md), [RTK.md](../../../RTK.md)

---

## 1. Decision Context
`ADR-039 §4.2` (`OD-P05-04`) reserves provider slot `direct_psp` (`category = 'psp'`) with `default_gate = 'DISABLED'`, pending selection of the primary Iranian Shaparak direct PSP (`SEP` Saman Electronic Payment vs. `PEC` Parsian E-Commerce) and explicit documentation of customer terminal prerequisites.

### Options Evaluated (`sep.shaparak.ir` vs. `pec.shaparak.ir`)
| Criteria | `SEP` — Saman Electronic Payment (`sep.shaparak.ir`) | `PEC` — Parsian E-Commerce (`pec.shaparak.ir`) |
|---|---|---|
| **Transport / Protocol** | Native **JSON over HTTPS REST** (`wp_remote_post`, zero PHP extension dependencies) | Legacy **SOAP 1.1 / WSDL** (`SaleService.asmx?WSDL`, requires PHP `ext-soap` extension) |
| **Token Request** | `POST https://sep.shaparak.ir/onlinepg/onlinepg` (`Action="token"`, `TerminalId`, `Amount` IRR, `ResNum`, `RedirectUrl`) | `SalePaymentRequest` SOAP envelope (`LoginAccount` PIN, `Amount` IRR, `OrderId`, `CallBackUrl`) |
| **Verify & Reverse** | `POST .../ipg/VerifyTransaction` & `POST .../ipg/ReverseTransaction` using `TerminalId` + `RefNum` returning `OriginalAmount` IRR + masked PAN | `ConfirmPayment` & `ReversalRequest` SOAP services using `LoginAccount` + `Token` |
| **WordPress Shared-Host Portability** | High (works identically across Theme, Plugin, Docker, and standard WordPress PHP without `ext-soap`) | Lower (`ext-soap` often disabled on managed WordPress hosting) |
| **Settlement / Refunds Policy** | Automatic pre-settlement S2S `ReverseTransaction` mandatory on verify/amount/fulfillment error; post-settlement refunds handled manually or via terminal bank settlement | Same Shaparak S2S verify/reverse constraints |

---

## 2. Decision
1. **Selected First Direct PSP Target:** **`SEP` (Saman Electronic Payment — `sep.shaparak.ir`) REST JSON IPG** is selected as the primary `direct_psp` implementation target for `P05-PAYMENT-CODE-019`. (`PEC` remains deferred as an optional secondary adapter if a specific customer contract strictly mandates Parsian.)
2. **Protocol Contract (`P05-PAYMENT-CODE-019` Blueprint):**
   - **Token (`create`):** `POST https://sep.shaparak.ir/onlinepg/onlinepg` (`Action = "token"`, integer IRR `Amount`, unique `ResNum`, server `RedirectUrl`, `TerminalId` from `carmilla_payment_secrets['direct_psp']['terminal_id']`).
   - **Redirect:** Hosted browser form POST / top-level HTTPS navigation to `https://sep.shaparak.ir/OnlinePG/OnlinePG` with `token` (no embedded card entry in KMP clients).
   - **Callback Boundary:** Untrusted inbound callback parameters (`State`, `Status`, `RefNum`, `ResNum`, `TraceNo`, masked PAN) MUST NOT complete any order; verify `ResNum === intent_id` + Carmilla `callbackState` nonce/HMAC.
   - **Mandatory S2S `VerifyTransaction`:** `POST https://sep.shaparak.ir/verifyTxnRandomSessionkey/ipg/VerifyTransaction` with `{ TerminalId, RefNum }`; assert `ResultCode == 0` AND **`OriginalAmount === intent.amount_irr`** (integer IRR match) AND duplicate `RefNum` protection (`uniq_provider_ref`).
   - **Mandatory Fail-Safe `ReverseTransaction`:** `POST https://sep.shaparak.ir/verifyTxnRandomSessionkey/ipg/ReverseTransaction` automatically invoked if fulfillment fails fatally, `OriginalAmount` mismatches, or duplicate conflict happens within Shaparak's verify window.
   - **Post-Settlement Refunds:** Handled via manual review queue (`STATE_REFUND_MANUAL_REVIEW`) when `refund` capability is `false` on `direct_psp` (`ADR-039 §4.2`).

---

## 3. Customer Terminal Conditions & Prerequisites (Required Before `P05-PAYMENT-GATE-027` Live Activation)
Until ALL customer merchant prerequisites below are satisfied, `direct_psp` **MUST REMAIN `DISABLED`** in `ProviderCapabilityRegistry`:
1. **Active Shaparak / SEP Merchant Contract & eNamad:** Valid eNamad matching site domain and approved SEP merchant terminal contract.
2. **Server Static Outbound IP Whitelisting:** WordPress host static IPv4/IPv6 outbound egress registered in SEP merchant panel (`VerifyTransaction` / `ReverseTransaction` calls are IP-restricted by Shaparak/SEP).
3. **Authorized Callback Domain Match:** Exact site HTTPS domain (`https://<site-host>/wp-json/carmilla/v1/api/payments/callback/direct_psp`) registered with SEP terminal without open-redirect wildcards.
4. **Server-Side Secret Storage:** `terminal_id` (and `merchant_key` / PIN if configured per merchant tier) stored strictly in `carmilla_payment_secrets['direct_psp']` (`autoload=false`), zero client/manifest exposure.
5. **Reconciliation & Ledger Alignment:** `PaymentReconciliationService` & `SettlementLedgerService` Bank CSV import (`settled_at`, `gross_irr`, `fee_irr`, `reserve_irr`, `net_irr`) operational for daily Shaparak batch reconciliation.

---

## 4. Consequences & Rollback
- **Unblocks:** `P05-PAYMENT-CODE-019` (`adapter PSP منتخب | token/redirect/callback/verify/settle/refund contract tests`).
- **Overridable Decision:** If the business owner later contracts with `PEC` instead of `SEP`, switching before `P05-PAYMENT-GATE-027` affects only the isolated `direct_psp` provider adapter (`ADR-040` supersession); core payment intents, state machine, and settlement tables require zero schema changes.
