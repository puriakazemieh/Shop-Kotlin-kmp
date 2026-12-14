# P05-PAYMENT-CODE-009 — Verification & Implementation Summary

- **Task:** `P05-PAYMENT-CODE-009` — outbox fulfillment و entitlement grant/revoke
- **ADR Reference:** `docs/architecture/adr/ADR-039-DUAL-HOST-PAYMENT-PLATFORM-AND-PROVIDER-MATRIX.md` (§3)
- **Date:** 2026-12-14
- **Baseline:** Commit `04f334d3`, `./gradlew.bat :composeApp:compileKotlinJvm` (`BUILD SUCCESSFUL`, exit `0`)
- **Host / Environment:** Windows 11 + Docker `test-env-wordpress-test-1` (WordPress `7.1.3`, WooCommerce active, MariaDB `10.6.28`)

## Implemented Changes
1. [`wordpress/packages/carmilla-core/inc/Payment/OutboxFulfillmentService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/OutboxFulfillmentService.php):
   - **`enqueue_grant_for_intent(string $intent_id, ?\WC_Order $order)`:** Persists durable `ENTITLEMENT_GRANT` outbox job (`UNIQUE effect_key = grant_<intent_id>`) atomically right on verification before entitlement mutation.
   - **`process_intent_outbox()` & `process_pending_outbox()`:** Locked per-intent outbox worker with `MAX_ATTEMPTS = 5` and `DEAD_LETTER` isolation; grants paid `cb_course` enrollments (`cb_course_enrolled_{$cid}` + `cb_course_prog_{$cid}`), confirms `cb_appointment` bookings (`cb_status = CONFIRMED`), records authoritative user entitlement ledger (`carmilla_granted_entitlements`), marks order meta `_carmilla_entitlement_status = GRANTED`, and advances `VERIFIED -> DELIVERED` when domain entitlement targets exist.
   - **`enqueue_revoke_for_intent()` & `apply_revoke()`:** Revokes course enrollment, marks `cb_appointment` `CANCELLED`, updates user ledger to `REVOKED`, transitions `WC_Order` to `refunded`, and records `ENTITLEMENT_REVOKED` audit event.
2. [`CallbackVerifierService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php), [`PaymentLockIdempotencyService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/PaymentLockIdempotencyService.php), [`Carmilla_Kernel.php`](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php):
   - Wired durable outbox enqueue & execution after S2S `VERIFIED`, recovery inside `recover_intent()`, and full-refund revocation inside `execute_refund()`.
3. [`wordpress/packages/carmilla-core/tests/test-outbox-fulfillment-009.php`](../../../wordpress/packages/carmilla-core/tests/test-outbox-fulfillment-009.php):
   - Fault-injected acceptance test verifying zero entitlement loss when crashing between verify and grant, idempotent sweep recovery, zero duplicate grants, and clean full-refund revocation across `theme`, `plugin`, and `co-install`.

## Executed Checks & Results
- PHP Syntax Lint (`php -l` inside `test-env-wordpress-test-1` on `OutboxFulfillmentService.php`, `CallbackVerifierService.php`, `PaymentLockIdempotencyService.php`): exit `0`.
- `test-outbox-fulfillment-009.php` from BOTH `carmilla-bridge` and `carmilla-theme` paths: `43 passed, 0 failed` each (exit `0`).
- Full P05 Regression Suite (`test-payment-core-002.php` `55/55`, `003` `26/26`, `004` `24/24`, `005` `47/47`, `006` `38/38`, `007` `38/38`, `008` `40/40`, `009` `43/43`): exit `0`, zero failures.
- Baseline `./gradlew.bat :composeApp:compileKotlinJvm`: exit `0` (`BUILD SUCCESSFUL`).
- Packager Verification: `test-sku-packager.cjs` (`14 passed, 0 failed`, exit `0`) + `assemble-sku-zip.cjs` (`--host theme` & `--host plugin`) confirmed `OutboxFulfillmentService.php` packaged in both commerce ZIPs (temp artifacts removed).

## Security & Rollback Notes
- Domain entitlements (courses, appointments, features) unlock strictly from server-side outbox rows triggered by S2S `VERIFIED` intents and revoke on full refund (`REFUNDED`).
- **Rollback:** Revert the commit introducing `OutboxFulfillmentService.php` and the outbox enqueue/revoke calls in `CallbackVerifierService.php` and `PaymentLockIdempotencyService.php`.
