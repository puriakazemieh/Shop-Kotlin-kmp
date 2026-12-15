# P05-PAYMENT-CODE-017 — Evidence & Verification Summary

- **Task ID:** `P05-PAYMENT-CODE-017`
- **Title:** `SnappPayProvider فقط پس از Task 016` (`تا قبل از contractProfile verified، provider disabled`)
- **Date (UTC):** `2026-12-15`
- **Baseline Commit:** `f653e988` (`docs(payment): P05-PAYMENT-DISC-016 archive official SnappPay merchant contract profile`)
- **Final Status:** `DONE` (verified across Plugin & Theme hosts in real Docker WordPress + WooCommerce + MariaDB runtime using deterministic `pre_http_request` stubs grounded in the `P05-PAYMENT-DISC-016` contract archive)

## Architecture & Implementation Summary
1. **Strict `contractProfile` Verification Gate (`ProviderCapabilityRegistry` & `SnappPayProvider`):**
   - `ProviderCapabilityRegistry::is_snapppay_contract_profile_verified()` fail-closes `snapppay` as `DISABLED` (`hideInCustomerUi = true`) whenever `contractProfileVerified` is false/missing — even if `gateStatus = 'PASSED'` and OAuth secrets are present — until the verified `snapppay.ir` contract profile is confirmed.
2. **SnappPay Online Payment Provider (`SnappPayProvider`, `api.snapppay.ir`):**
   - Implements `P05-PAYMENT-DISC-016` contract (`docs/evidence/P05-PAYMENT-DISC-016/snapppay-contract-profile.json`):
     - `get_oauth_token()`: Basic-auth `POST /api/online/v1/oauth/token` (`scope=online-merchant`, bounded transient cache respecting `3600s` TTL).
     - `check_eligible()`: `GET /api/online/offer/v1/eligible?amount={irr}`.
     - `request_payment_token()`: `POST /api/online/payment/v1/token` generating unique 5–10 char `transactionId`, canonical integer IRR `amount`, and validating HTTPS `.snapppay.ir` `paymentPageUrl`.
     - `verify_payment()`: callback `state=OK` & `transactionId` check, 30s timeout `POST /api/online/payment/v1/verify`, automatic **`/api/online/payment/v1/status` recovery** on 30s transport timeout (`VERIFY -> settle`, `PENDING -> retry verify`), and mandatory **`POST /api/online/payment/v1/settle`**.
     - `refund_or_cancel()`: pre-settle full `POST /api/online/payment/v1/revert`, post-settle full `POST /api/online/payment/v1/cancel`, and post-settle partial reduction `POST /api/online/payment/v1/update`.
3. **Shared Core & WooCommerce Integration:**
   - `WC_Gateway_Carmilla_SnappPay`, `CarmillaGatewayBootstrap`, `HostedRedirectService`, `CallbackVerifierService`, and `Carmilla_Kernel` share one implementation identically across Theme-only, Plugin-only, and Co-install hosts.

## Changed Files
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/inc/Payment/ProviderCapabilityRegistry.php`
- `wordpress/packages/carmilla-core/inc/Payment/SnappPayProvider.php`
- `wordpress/packages/carmilla-core/inc/Payment/WC_Gateway_Carmilla_SnappPay.php`
- `wordpress/packages/carmilla-core/inc/Payment/CarmillaGatewayBootstrap.php`
- `wordpress/packages/carmilla-core/inc/Payment/HostedRedirectService.php`
- `wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php`
- `wordpress/packages/carmilla-core/tests/test-snapppay-provider-017.php`
- `docs/evidence/P05-PAYMENT-CODE-017/summary.md`
- `docs/tasks/P05-PAYMENT-CODE-017.md`
- `docs/tasks/P05-PAYMENT-ADR-018.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Commands & Verification Results
| Check | Command | Exit Code | Result |
| --- | --- | --- | --- |
| Baseline KMP JVM | `./gradlew.bat :composeApp:compileKotlinJvm` | `0` | `BUILD SUCCESSFUL` |
| PHP Syntax Lint (`php -l`) | `docker exec test-env-wordpress-test-1 sh -c "php -l ..."` (all 8 PHP files) | `0` | Zero syntax errors |
| Dual-Host P05-017 Acceptance | `docker exec test-env-wordpress-test-1 sh -c "php .../carmilla-bridge/.../test-snapppay-provider-017.php && php .../carmilla-theme/.../test-snapppay-provider-017.php"` | `0` | `ALL P05-PAYMENT-CODE-017 TESTS PASSED` on Plugin & Theme hosts |
| Full P05 Regression Suite (`002`–`017`) | `docker exec test-env-wordpress-test-1 php .../tests/test-*.php` (14 files) | `0` | All 14 suites passed (`0` failures) |
| Packager Suite | `node tools/wordpress-packaging/test-sku-packager.cjs` | `0` | `14 passed, 0 failed` |
| ZIP Packaging Check | `node tools/wordpress-packaging/assemble-sku-zip.cjs` (`theme-commerce`, `plugin-commerce`) | `0` | Verified `SnappPayProvider.php` present in both ZIPs; temporary `.artifacts/p05-017/` removed |

## Limitations & Security Check
- Live SnappPay sandbox/production merchant credentials were NOT stored or invoked; API calls were verified deterministically with `pre_http_request` HTTP stubs.
- SnappPay remains `DISABLED` by default until site operator verifies `contractProfile` + credentials + `P05-PAYMENT-GATE-026`.
