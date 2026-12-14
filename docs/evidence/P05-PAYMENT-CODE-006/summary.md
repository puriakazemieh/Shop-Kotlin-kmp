# P05-PAYMENT-CODE-006 — Verification & Implementation Summary

- **Task:** `P05-PAYMENT-CODE-006` — hosted redirect + opaque HTTPS result session
- **ADR Reference:** `docs/architecture/adr/ADR-039-DUAL-HOST-PAYMENT-PLATFORM-AND-PROVIDER-MATRIX.md` (§3, §5.2)
- **Date:** 2026-12-14
- **Baseline:** Commit `1c7e1846`, `./gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs` (`BUILD SUCCESSFUL`, exit `0`)
- **Host / Environment:** Windows 11 + Docker `test-env-wordpress-test-1` (WordPress `7.1.3`, WooCommerce active, MariaDB `10.6.28`) + KMP (`JVM` & `JS`)

## Implemented Changes
### WordPress Shared Core (`wordpress/packages/carmilla-core/`)
1. [`HostedRedirectService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/HostedRedirectService.php):
   - Enforces short-lived opaque result/checkout TTL (`SESSION_TTL_SECONDS = 900`, rejecting stale pre-verify sessions with HTTP `410 SESSION_EXPIRED`).
   - `issue_hosted_redirect(int $user_id, string $session_token, string $return_mode = 'https')`: enforces ownership (`401`/`403`), expiry (`410`), provider capability availability (`403`), transitions `CREATED -> PENDING_REDIRECT` via `PaymentStateMachine::assertTransition()`, logs `EVENT_REDIRECT_ISSUED` in `carmilla_payment_events`, validates checkout target URL safety (HTTPS / local dev scheme, never merchant keys), and builds `resultUrl` carrying **ONLY** `sessionToken`.
   - `render_opaque_result_session(string $session_token, array $untrusted_query)`: resolves session strictly by opaque `sessionToken`, ignores all untrusted URL flags (`status`, `success`, `amount`, `cart`, `paid`, `refId`, `authority`), executes zero order/cart mutations, and requires authoritative status lookup.
2. [`CheckoutSessionService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/CheckoutSessionService.php), [`PaymentRestController.php`](../../../wordpress/packages/carmilla-core/inc/Payment/PaymentRestController.php), [`Carmilla_Kernel.php`](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php):
   - Registered `POST /carmilla/v1/api/payments/sessions/(?P<token>[a-zA-Z0-9_-]+)/redirect` and `GET /carmilla/v1/api/payments/result`.
   - Enriched session DTOs with `paid`, `expired`, `expiresAt`, and `resultUrl`.
3. [`test-hosted-redirect-006.php`](../../../wordpress/packages/carmilla-core/tests/test-hosted-redirect-006.php):
   - Verifies opaque redirect issuance, URL parameter isolation, forged `status=success&amount=1&cart=clear` rejection, `410` session expiry, and foreign user denial across `theme`, `plugin`, and `co-install` host modes.

### KMP Client (`core/`, `feature/cart/`, `composeApp/`)
1. [`PaymentEventBus.kt`](../../../core/common/src/commonMain/kotlin/com/kazemieh/common/PaymentEventBus.kt) & [`Screen.kt`](../../../core/common/src/commonMain/kotlin/com/kazemieh/common/Screen.kt):
   - Added `PaymentRedirectLinkParser.parseOpaqueResultUri(...)` extracting strictly opaque `sessionToken` or lookup ID `token` while ignoring forged `status`/`amount`/`cart` query parameters, plus `isSafeExternalCheckoutUrl(...)`.
   - Added optional `sessionToken: String? = null` to `Screen.PaymentCompleted`.
2. [`PaymentResponse.kt`](../../../core/network/src/commonMain/kotlin/com/kazemieh/network/payment/dto/response/PaymentResponse.kt), [`PaymentApi.kt`](../../../core/network/src/commonMain/kotlin/com/kazemieh/network/payment/PaymentApi.kt), [`PaymentApiImpl.kt`](../../../core/network/src/commonMain/kotlin/com/kazemieh/network/payment/PaymentApiImpl.kt), [`PaymentDataSource.kt`](../../../core/data/src/commonMain/kotlin/com/kazemieh/data/payment/source/PaymentDataSource.kt), [`PaymentDataSourceImpl.kt`](../../../core/data/src/commonMain/kotlin/com/kazemieh/data/payment/source/PaymentDataSourceImpl.kt), [`PaymentRepository.kt`](../../../core/domain/src/commonMain/kotlin/com/kazemieh/domain/payment/PaymentRepository.kt), [`PaymentRepositoryImpl.kt`](../../../core/data/src/commonMain/kotlin/com/kazemieh/data/payment/repository/PaymentRepositoryImpl.kt), [`GetPaymentSessionStatusUseCase.kt`](../../../core/domain/src/commonMain/kotlin/com/kazemieh/domain/payment/GetPaymentSessionStatusUseCase.kt):
   - Added authoritative `GET api/payments/sessions/{sessionToken}` endpoint client, mapper, and domain use case.
3. [`PaymentViewModel.kt`](../../../feature/cart/src/commonMain/kotlin/com/kazemieh/cart/payment_completed/PaymentViewModel.kt), [`PaymentContract.kt`](../../../feature/cart/src/commonMain/kotlin/com/kazemieh/cart/payment_completed/PaymentContract.kt), [`PaymentCompleted.kt`](../../../feature/cart/src/commonMain/kotlin/com/kazemieh/cart/payment_completed/PaymentCompleted.kt), [`CheckoutViewModel.kt`](../../../feature/cart/src/commonMain/kotlin/com/kazemieh/cart/checkout/CheckoutViewModel.kt), [`CartModule.kt`](../../../feature/cart/src/commonMain/kotlin/com/kazemieh/cart/CartModule.kt):
   - Validates external redirect URL via `PaymentRedirectLinkParser.isSafeExternalCheckoutUrl(...)` before opening system browser (`LocalUriHandler`, zero WebView / zero direct card form / zero merchant keys).
   - `PaymentViewModel` queries `GetPaymentSessionStatusUseCase` authoritatively when `sessionToken` is present and clears the cart **only** after server confirms non-expired paid/verified status.
4. [`AppNavigation.kt`](../../../core/navigation/src/commonMain/kotlin/com/kazemieh/navigation/AppNavigation.kt), [`OrdersNavigation.kt`](../../../core/navigation/src/commonMain/kotlin/com/kazemieh/navigation/OrdersNavigation.kt), [`jvmMain/main.kt`](../../../composeApp/src/jvmMain/kotlin/com/kazemieh/shop/main.kt), [`MainViewController.kt`](../../../composeApp/src/iosMain/kotlin/com/kazemieh/shop/MainViewController.kt), [`webMain/main.kt`](../../../composeApp/src/webMain/kotlin/com/kazemieh/shop/main.kt):
   - Removed hardcoded `success = true` on deep-link arrival and routed all platform deep-link entrypoints through `PaymentRedirectLinkParser.parseOpaqueResultUri(...)`.
5. [`HostedRedirectOpaqueSessionTest.kt`](../../../composeApp/src/jvmTest/kotlin/com/kazemieh/shop/HostedRedirectOpaqueSessionTest.kt):
   - Tests forged URL parameter stripping, checkout URL validation, and `PaymentViewModel` server-authoritative cart preservation (`0` clears on unpaid/expired, `1` clear only after server `VERIFIED`).

## Executed Checks & Results
- PHP Syntax Lint (`php -l` on `HostedRedirectService.php`, `CheckoutSessionService.php`, `PaymentRestController.php`): exit `0`, zero errors.
- Docker WordPress Acceptance & Regression Suites (`P05-002` through `P05-006`, Plugin + Theme paths for `006`):
  - `test-payment-core-002.php`: `55 passed, 0 failed` (exit `0`)
  - `test-payment-schema-003.php`: `26 passed, 0 failed` (exit `0`)
  - `test-woo-gateway-base-004.php`: `24 passed, 0 failed` (exit `0`)
  - `test-checkout-session-005.php`: `47 passed, 0 failed` (exit `0`)
  - `test-hosted-redirect-006.php` (Plugin & Theme paths): `38 passed, 0 failed` each (exit `0`)
- KMP Build & Unit/Adapter Tests (`./gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs :composeApp:jvmTest --tests "com.kazemieh.shop.HostedRedirectOpaqueSessionTest" --tests "com.kazemieh.shop.FoundationSmokeRealAdapterTest"`): exit `0` (`BUILD SUCCESSFUL`).
- Client Security Scan (`Select-String` across `core`, `feature`, `composeApp/src`): zero `WebView`, zero card input fields, zero merchant keys in client app code.
- Packager & Commerce ZIP check (`test-sku-packager.cjs`: `14 passed, 0 failed`; `assemble-sku-zip.cjs` for `--host theme` and `--host plugin`): confirmed `HostedRedirectService.php` packaged in both ZIPs (temp artifacts removed).

## Security & Rollback Notes
- Zero WebView card capture, zero direct card entry, zero merchant keys anywhere in client code (`composeApp/`, `core/`, `feature/`).
- Forged query flags (`status=success`, `amount=1`, `cart=clear`) have zero effect on `WC_Order` or client cart.
- **Rollback:** Revert the commit introducing `HostedRedirectService.php`, the REST redirect/result additions, and `PaymentRedirectLinkParser` / `GetPaymentSessionStatusUseCase` client wiring.
