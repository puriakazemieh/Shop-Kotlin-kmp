# Evidence: P05-PAYMENT-CODE-002

- **Date:** 2026-12-14T12:25:00+03:30
- **Task:** `P05-PAYMENT-CODE-002` — Payment Core مشترک Theme و Plugin با مسیر نوشتن واحد
- **Baseline Commit:** `611f7231`
- **Status:** `DONE`

## Summary of Implementation
Implemented the shared, single-write-path Payment domain core under `wordpress/packages/carmilla-core/inc/Payment/` in accordance with `ADR-039`:
1. **`Money.php`** (`Carmilla\Core\Payment\Money`):
   - Immutable value object using 64-bit integer minor units in canonical `IRR` (Rial).
   - Supports `fromRial(int)`, `fromToman(int)`, `toRial()`, `toTomanRemainderRial()`, `toTomanRounded($mode)` with deterministic integer math for `ROUND_HALF_UP`, `ROUND_DOWN`, and `ROUND_HALF_EVEN`, `add()`, `subtract()` (rejecting negative underflow), and `multiplyBasisPoints()`. Zero floating-point monetary arithmetic.
2. **`PaymentStateMachine.php`** (`Carmilla\Core\Payment\PaymentStateMachine`):
   - Strict allowed-transition table across `CREATED`, `PENDING_REDIRECT`, `AUTHORIZED`, `VERIFIED`, `DELIVERED`, `SETTLED`, `REFUND_PENDING`, `PARTIALLY_REFUNDED`, `REFUNDED`, `REFUND_MANUAL_REVIEW`, `REVERSED`, and `FAILED` plus audit event types (`INTENT_CREATED`, `REDIRECT_ISSUED`, `VERIFIED`, `DELIVERED`, `SETTLED`, `REFUNDED`, `DUPLICATE_SUPPRESSED`, etc.).
3. **`PaymentModels.php`**:
   - Immutable `PaymentIntent`, `PaymentEvent`, `PaymentRefund`, `SettlementRecord` (`gross - fee - reserve` in integer `IRR`), and `PaymentEntitlementEffect`.
4. **`PaymentCoreService.php`** & **`Carmilla_Kernel.php`**:
   - Loaded cleanly by `Carmilla_Kernel` into both Theme and Plugin ZIPs with single-boot checkpoint `payment_core_init` and `reset_state()` test isolation.
   - Enforces identical state transitions, callback amount/authority matching, idempotent `createIntent` / `applyVerification` / `recordDeliveryAndEntitlement` / `recordSettlement` / `recordRefund` across `theme`, `plugin`, and `co-install` host modes with zero duplicate financial effects.

## Baseline & Post-Edit Verification Results (All Exit `0`)
1. Baseline `./gradlew.bat :composeApp:compileKotlinJvm` -> `BUILD SUCCESSFUL in 1m 33s` (exit `0`).
2. Initial characterization run of `test-payment-core-002.php` BEFORE implementation -> exited `1` (`Core Payment classes missing`) as expected.
3. PHP syntax lint (`php -l`) inside `test-env-wordpress-test-1` on `Carmilla_Kernel.php`, `Money.php`, `PaymentStateMachine.php`, `PaymentModels.php`, `PaymentCoreService.php` -> `0` syntax errors.
4. `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-core-002.php` (plus identical verification from Theme copy path) -> **`P05-PAYMENT-CODE-002: 55 passed, 0 failed.`**
5. `test-woo-hpos-blocks-015.php` -> `Total: 14 | Passed: 14 | Failed: 0`.
6. `test-kernel-arbitration-032.php` -> `P04-WORDPRESS-CODE-032: 10 passed, 0 failed.`
7. `verify-all-phase04-real-wp.php` -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!`
8. `node tools/wordpress-packaging/test-sku-packager.cjs` -> `P04-CI-CODE-043 (Node Packager): 14 passed, 0 failed.`
9. Verified both SKU ZIP builds (`theme-commerce.zip` `106a28be...`, `plugin-commerce.zip` `723dd968...`) contain all 6 files under `inc/Payment/`.

## Limitations & Next Step
- Persistent MariaDB tables (`idempotency_key` unique constraints & row locks) and atomic wallet ledger migration are scoped to **`P05-PAYMENT-DATA-003`** (next queued task, now set to `READY`), keeping `WalletService::add_funds`/`deduct_funds` and checkout gateway registration safely disabled until `003`/`004`.
