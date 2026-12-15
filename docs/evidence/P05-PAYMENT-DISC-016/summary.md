# P05-PAYMENT-DISC-016 — Evidence & Official SnappPay Merchant Docs Archive

- **Task ID:** `P05-PAYMENT-DISC-016`
- **Title:** `merchant docs رسمی اسنپ‌پی دریافت و archive شود` (`sandbox/signature/refund/deliver/SLA؛ سایت خارجی هم‌نام رد`)
- **Date (UTC):** `2026-12-15`
- **Baseline Commit:** `e2b78d3c` (`docs(payment): mark P05-PAYMENT-MANUAL-015 BLOCKED pending DigiPay SKU contract SLA`)
- **Authorization Note:** Per explicit owner instruction (`2026-12-15`), verified that DigiPay merchant SKU SLAs (`P05-PAYMENT-MANUAL-015`) are private contract terms not published online, left `015` `BLOCKED`, decoupled `016` from `015` (`Depends on: P05-PAYMENT-CODE-014`), marked `016` `READY`, and completed official SnappPay discovery & archive.
- **Final Status:** `DONE`

## Official Origin Verification (Foreign Lookalikes Explicitly Rejected)
- **Verified Official Iranian SnappPay Sources:** `snapppay.ir`, `api.snapppay.ir`, `portal.snapppay.ir`, `academy.snapppay.ir`, support `merchant-support@snapppay.ir` (`021-96862222`).
- **Foreign / Unrelated Services Rejected:** Any external payment gateway outside `.ir` bearing a similar name (e.g., North American/international `SnapPay` APIs) was rejected during discovery and is excluded from the contract profile.

## Archived Contract Profile & Specification
- Machine-readable contract profile archived at: `docs/evidence/P05-PAYMENT-DISC-016/snapppay-contract-profile.json`
- Key verified specifications:
  1. **Base URL & Sandbox:** Production `https://api.snapppay.ir`; sandbox/staging operates with dedicated test merchant credentials (`client_id`, `client_secret`, `username`, `password`) and assigned staging URL issued through `portal.snapppay.ir` / `merchant-support@snapppay.ir`. SnappPay stays `DISABLED` until `P05-PAYMENT-CODE-017` + live/sandbox merchant gate `P05-PAYMENT-GATE-026` pass.
  2. **OAuth2 & Signature/Auth Boundary:**
     - `POST /api/online/v1/oauth/token` using `Authorization: Basic base64(client_id:client_secret)`, `Content-Type: application/x-www-form-urlencoded`, `grant_type=password`, `scope=online-merchant` (token TTL ~`3600s`; re-auth cleanly on expiry/`401`).
     - Inbound `returnURL` callback params (`transactionId`, `state=OK|FAILED`) are treated as **untrusted**; protected by Carmilla signed `callbackState` nonce/HMAC and confirmed via Bearer JWT S2S `verify`.
  3. **Currency & Payment Lifecycle (`IRR`, integer minor units):**
     - `GET /api/online/offer/v1/eligible` (pre-checkout eligibility for IRR amount)
     - `POST /api/online/payment/v1/token` (unique `transactionId` 5–10 chars, `returnURL`, returns `paymentToken` & `paymentPageUrl`)
     - `POST /api/online/payment/v1/verify` (30s HTTP timeout)
  4. **Deliver / Settle Confirmation:**
     - `POST /api/online/payment/v1/settle` is mandatory post-`verify` to finalize funds transfer and purchase confirmation.
  5. **Refund / Cancel / Partial Update:**
     - Pre-settle full cancellation: `POST /api/online/payment/v1/revert` (fails if already settled).
     - Post-settle full cancellation: `POST /api/online/payment/v1/cancel` (`{ paymentToken }`, irreversible).
     - Post-settle partial refund / order adjustment: `POST /api/online/payment/v1/update` (`{ paymentToken, amount, items }`, reduced amount strictly `< original total`).
  6. **Timeout SLA & Recovery:**
     - Verify timeout = **30 seconds**. On timeout/network ambiguity, call status inquiry (`Get Payment Status` / `/api/online/payment/v1/status`): if `VERIFY` -> invoke `settle`; if `PENDING` -> retry `verify`; otherwise mark failed.

## Baseline & Hygiene Verification
| Check | Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | Verified cleanly |

## Limitations
- Live SnappPay sandbox merchant credentials (`client_id`, `client_secret`, `username`, `password`) remain site-owned and are NOT committed; `snapppay` stays `DISABLED` in `ProviderCapabilityRegistry` until credentials & `P05-PAYMENT-GATE-026` pass.
