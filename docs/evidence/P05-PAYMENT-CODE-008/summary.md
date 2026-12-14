# P05-PAYMENT-CODE-008 — Verification & Implementation Summary

- **Task:** `P05-PAYMENT-CODE-008` — idempotency و lock برای callback/refund/deliver
- **ADR Reference:** `docs/architecture/adr/ADR-039-DUAL-HOST-PAYMENT-PLATFORM-AND-PROVIDER-MATRIX.md` (§3, §5.3)
- **Date:** 2026-12-14
- **Baseline:** Commit `628d872c`, `./gradlew.bat :composeApp:compileKotlinJvm` (`BUILD SUCCESSFUL`, exit `0`)
- **Host / Environment:** Windows 11 + Docker `test-env-wordpress-test-1` (WordPress `7.1.3`, WooCommerce active, MariaDB `10.6.28`)

## Implemented Changes
1. [`wordpress/packages/carmilla-core/inc/Payment/PaymentLockIdempotencyService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/PaymentLockIdempotencyService.php):
   - **Lease Lock + MariaDB `GET_LOCK` (`acquire_lease`, `release_lease`, `with_intent_lock`):** Prevents concurrent race mutations on the same payment intent across WordPress workers and recovers expired lease locks cleanly after worker crashes.
   - **`recover_intent(string $intent_id)`:** Reconciles interrupted post-verify state (e.g., `VERIFIED` intent in MariaDB whose `WC_Order` remained unpaid after a crash) without duplicate charges or events.
   - **`execute_deliver(string $intent_id, string $effect_key, array $feature_ids, ?callable $deliver_fn)`:** Rejects out-of-order deliveries prior to `VERIFIED` (`409 OUT_OF_ORDER_NOT_VERIFIED`), persists a `PENDING` row keyed by `UNIQUE(effect_key)` in `carmilla_payment_outbox`, resumes crashed `PENDING` deliveries cleanly with zero duplicate rows or duplicate side effects, transitions `VERIFIED -> DELIVERED`, and returns `duplicate: true` on replays.
   - **`execute_refund(string $intent_id, int $amount_irr, string $idempotency_key, string $reason, ?callable $provider_refund_fn)`:** Rejects non-verified intents (`409 INTENT_NOT_REFUNDABLE`), enforces `refunded_irr + amount_irr <= amount_irr` (`422 REFUND_EXCEEDS_PAID_AMOUNT`), persists `PENDING` row keyed by `UNIQUE(idempotency_key)` in `carmilla_payment_refunds`, resumes crashed `PENDING` refunds cleanly without duplicate rows or extra provider refunds, routes unsupported provider refund ops to `REFUND_MANUAL_REVIEW`, and suppresses duplicate keys (`duplicate: true`).
2. [`wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php`](../../../wordpress/packages/carmilla-core/inc/Payment/CallbackVerifierService.php) & [`Carmilla_Kernel.php`](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php):
   - Loaded `PaymentLockIdempotencyService` in Shared Core and wrapped `CallbackVerifierService::handle_callback()` execution (`process_locked_callback()`) inside `with_intent_lock($intent_id)`, re-reading authoritative DB state under lock so duplicate callbacks and late out-of-order `NOK` callbacks never downgrade `VERIFIED`, never re-run S2S verify, and heal interrupted order completion cleanly.
3. [`wordpress/packages/carmilla-core/tests/test-idempotency-lock-008.php`](../../../wordpress/packages/carmilla-core/tests/test-idempotency-lock-008.php):
   - Acceptance suite covering lock contention, duplicate callback replay, late out-of-order `NOK`, pre-verify out-of-order `deliver`, crash recovery across callback/deliver/refund, and over-refund guard across `theme`, `plugin`, and `co-install`.

## Executed Checks & Results
- PHP Syntax Lint (`php -l` inside `test-env-wordpress-test-1` on `PaymentLockIdempotencyService.php` & `CallbackVerifierService.php`): exit `0`.
- `test-idempotency-lock-008.php` from BOTH `carmilla-bridge` and `carmilla-theme` paths: `40 passed, 0 failed` each (exit `0`).
- Full P05 Regression Suite (`test-payment-core-002.php` `55/55`, `003` `26/26`, `004` `24/24`, `005` `47/47`, `006` `38/38`, `007` `38/38`, `008` `40/40`): exit `0`, zero failures.
- Baseline `./gradlew.bat :composeApp:compileKotlinJvm`: exit `0` (`BUILD SUCCESSFUL`).
- Packager Verification: `test-sku-packager.cjs` (`14 passed, 0 failed`, exit `0`) + `assemble-sku-zip.cjs` (`--host theme` & `--host plugin`) confirmed `PaymentLockIdempotencyService.php` packaged in both commerce ZIPs (temp artifacts deleted).

## Security & Rollback Notes
- All locking, crash recovery, outbox, and refund tracking runs exclusively through server-side Shared Core (`carmilla-core`) tables with InnoDB `UNIQUE` constraints; zero secrets persisted in locks, outbox payloads, or logs.
- **Rollback:** Revert the commit introducing `PaymentLockIdempotencyService.php` and the lock wrapper in `CallbackVerifierService.php`.
