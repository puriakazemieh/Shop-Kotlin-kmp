# P05-PAYMENT-CODE-014 — Evidence & Verification Summary

- **Task ID:** `P05-PAYMENT-CODE-014`
- **Title:** `DigiPayProvider با OAuth/ticket/verify/deliver/refund` (`sandbox + providerId/amount/type match`)
- **Date (UTC):** `2026-12-14`
- **Baseline Commit:** `0512339d` (`feat(payment): P05-PAYMENT-OPS-013 settlement ledger dashboard and CSV fallback`)
- **Final Status:** `DONE` (verified across Plugin & Theme hosts in real WordPress + WooCommerce + MariaDB Docker runtime via deterministic `pre_http_request` stubs against DigiPay UAT/Live v2022-02-02 contract; production/live activation remains cleanly gated behind `P05-PAYMENT-MANUAL-015` & `P05-PAYMENT-GATE-025`)

## Architecture & Implementation Summary
1. **DigiPay UPG v2022-02-02 Provider Adapter (`DigiPayProvider`):**
   - Environment switching between Sandbox/UAT (`https://uat.mydigipay.com/digipay/api`) and Production (`https://api.mydigipay.com/digipay/api`), governed by `carmilla_payment_provider_gates['digipay']` (`default_gate = DISABLED`) and server-only `carmilla_payment_secrets['digipay']` (`autoload=false`).
   - `get_oauth_token()`: Basic-auth `POST /oauth/token` (`grant_type=password` when username/password configured or `client_credentials`) with bounded transient caching (never written to client/autoload state).
   - `request_ticket()`: `POST /tickets/business?type={type}` (`Digipay-Version: 2022-02-02`, `Agent: WEB`) sending integer IRR `amount`, `providerId = intent_id`, `callbackUrl`, and validating HTTPS `.mydigipay.com` redirect URLs while storing ticket metadata (`ticketType`, `providerId`, `amountIrr`).
   - `verify_payment()`: `POST /purchases/verify?type={type}` strictly enforcing **`providerId`**, **`amount` (IRR)**, and **`type`** match against server intent and ticket metadata (`PROVIDER_ID_MISMATCH`, `TYPE_MISMATCH`, `AMOUNT_MISMATCH` -> HTTP `422` without mutating order/intent).
   - `deliver_purchase()` & `refund_purchase()`: `POST /purchases/deliver?type={type}` (`deliveryDate`, `invoiceNumber`, `trackingCode`, `products`) and `POST /purchases/refund?type={type}`.
2. **Shared Core & WooCommerce Integration:**
   - `HostedRedirectService`: initiates `DigiPayProvider::request_ticket()` on `initiateProvider=true` and resolves validated DigiPay `redirectUrl`.
   - `CallbackVerifierService`: handles `digipay` callback parameters (`trackingCode`, `providerId`, `amount`, `type`) and delegates S2S verification to `DigiPayProvider::verify_payment()`.
   - `OutboxFulfillmentService`: triggers `DigiPayProvider::deliver_purchase()` cleanly upon outbox grant (honoring filter `carmilla_digipay_defer_deliver` for upcoming `P05-PAYMENT-MANUAL-015` SKU timing rules without hardcoding delivery SLAs).
   - `WC_Gateway_Carmilla_DigiPay` & `CarmillaGatewayBootstrap`: registered idempotently across Theme, Plugin, and Co-install hosts, staying hidden/disabled while `digipay` gate is `DISABLED`.

## Changed Files
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/inc/Payment/DigiPayProvider.php`
- `wordpress/packages/carmilla-core/inc/Payment/WC_Gateway_Carmilla_DigiPay.php`
- `wordpress/packages/carmilla-core/inc/Payment/CarmillaGatewayBootstrap.php`
- `wordpress/packages/carmilla-core/inc/Payment/HostedRedirectService.php`
- `wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php`
- `wordpress/packages/carmilla-core/inc/Payment/OutboxFulfillmentService.php`
- `wordpress/packages/carmilla-core/tests/test-digipay-provider-014.php`
- `docs/evidence/P05-PAYMENT-CODE-014/summary.md`
- `docs/tasks/P05-PAYMENT-CODE-014.md`
- `docs/tasks/P05-PAYMENT-MANUAL-015.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Commands & Verification Results
| Check | Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | `BUILD SUCCESSFUL` |
| PHP Syntax Lint (`php -l`) | `docker exec test-env-wordpress-test-1 sh -c "php -l ..."` (all 8 PHP files) | `0` | Zero syntax errors |
| Dual-Host P05-014 Acceptance | `docker exec test-env-wordpress-test-1 sh -c "php .../carmilla-bridge/.../test-digipay-provider-014.php && php .../carmilla-theme/.../test-digipay-provider-014.php"` | `0` | `ALL P05-PAYMENT-CODE-014 TESTS PASSED` on Plugin & Theme hosts |
| Full P05 Regression Suite (`002`–`014`) | `docker exec test-env-wordpress-test-1 php .../tests/test-*.php` (13 files) | `0` | All 13 suites passed (`0` failures) |
| Packager Suite | `node tools/wordpress-packaging/test-sku-packager.cjs` | `0` | `14 passed, 0 failed` |
| ZIP Packaging Check | `node tools/wordpress-packaging/assemble-sku-zip.cjs` (`theme-commerce`, `plugin-commerce`) | `0` | Verified `DigiPayProvider.php` present in both ZIPs; temporary `.artifacts/p05-014/` removed |

## Limitations & Security Check
- Live DigiPay UAT/Production credentials were NOT used or stored; protocol contracts (`oauth/token`, `tickets/business`, `purchases/verify`, `purchases/deliver`, `purchases/refund`) were validated with deterministic `pre_http_request` HTTP stubs.
- DigiPay remains `DISABLED` by default until `P05-PAYMENT-MANUAL-015` (SKU deliver/settlement timing policy) and `P05-PAYMENT-GATE-025` pass.
