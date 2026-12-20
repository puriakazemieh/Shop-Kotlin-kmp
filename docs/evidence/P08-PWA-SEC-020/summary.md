# Evidence for P08-PWA-SEC-020 — Authoritative-Only Web/PWA Payment Result Handling

- **Task ID:** `P08-PWA-SEC-020`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `d5ce5806`
- **Status:** `DONE` (shared KMP authoritative contract + Web/PWA URL/history scrubbing verified by automated tests and JS/JVM compilation)

## What Was Verified & Hardened
1. **Shared KMP contract (`core/common` + `core/navigation`):**
   - `PaymentRedirectLinkParser.parseOpaqueResultUri(...)` in `core/common/src/commonMain/kotlin/com/kazemieh/common/PaymentEventBus.kt` strictly extracts ONLY opaque `sessionToken` or numeric lookup handle `token` and ignores forged `status`, `success`, `amount`, `cart`, `paid`, and `refId` parameters.
   - `AppNavigation.kt` (`core/navigation/src/commonMain/kotlin/com/kazemieh/navigation/AppNavigation.kt`) always navigates with `success = false` hardcoded until authoritative server verification (`PaymentViewModel` → `GetPaymentSessionStatusUseCase`) completes.
2. **Web/PWA URL & History Hardening (`core/common` + `composeApp/src/webMain`):**
   - Added additive helper `PaymentRedirectLinkParser.stripPaymentResultQueryParams(search)` in `PaymentEventBus.kt` to remove opaque payment tokens, forged status/amount/cart/paid/refId fields, and forbidden secret keys while preserving unrelated query parameters (e.g. `utm_source`).
   - Updated `handleWebDeepLink()` in `composeApp/src/webMain/kotlin/com/kazemieh/shop/main.kt` to scrub those query parameters via `window.history.replaceState(null, "", cleanUrl)` after publishing the opaque handle so forged params never linger in browser history or get replayed on reload.
3. **Unit Tests Added (`core/common/src/commonTest`):**
   - Added `stripPaymentResultQueryParams removes forged payment fields while preserving unrelated params` to `PaymentSecurityAuditTest.kt`.

## Automated Verification
- Command: `./gradlew.bat :core:common:jvmTest --tests "com.kazemieh.common.PaymentSecurityAuditTest" :composeApp:jvmTest --tests "com.kazemieh.shop.HostedRedirectOpaqueSessionTest" :composeApp:compileKotlinJs :composeApp:compileKotlinJvm --no-daemon`
- Result: **`BUILD SUCCESSFUL in 2m 2s`** (`301 actionable tasks: 207 executed, 94 up-to-date`, exit `0`).
- Verified scenarios:
  - Forged `status=success&amount=1&cart=clear&paid=true` ignored by parser.
  - `PENDING_REDIRECT / paid=false` → `AppResult.Error`, `cartClearCount == 0`.
  - Expired session → `AppResult.Error`, `cartClearCount == 0`.
  - Authoritative `VERIFIED / paid=true` → `AppResult.Success`, `cartClearCount == 1`.
  - `stripPaymentResultQueryParams` removes forged/payment fields while keeping unrelated query parameters.
  - Web (`main.kt`) + JVM compile cleanly.

## Known Limitation
- Full live end-to-end payment redirect round-trip in a browser against a live gateway sandbox depends on staging/production payment credentials (out of scope per task card).
