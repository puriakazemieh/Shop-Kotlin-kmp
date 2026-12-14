# Evidence: P05-PAYMENT-DATA-003

- **Date:** 2026-12-14T12:30:00+03:30
- **Task:** `P05-PAYMENT-DATA-003` — جدول‌ها، unique key و migration پرداخت
- **Baseline Commit:** `aab1046e`
- **Status:** `DONE`

## Summary of Implementation
Implemented `PaymentSchemaMigration` (`wordpress/packages/carmilla-core/inc/Payment/PaymentSchemaMigration.php`) and wired single-boot execution into `Carmilla_Kernel::init_core()` behind `SchemaRunner::register_checkpoint('payment_schema_init')`:
1. **Seven InnoDB Tables (UTF8MB4, 64-bit integer `IRR` columns):**
   - `carmilla_payment_intents` (`UNIQUE`: `uniq_intent_id`, `uniq_idempotency_key`, `uniq_provider_ref(provider_id, provider_ref)`, `uniq_session_token`)
   - `carmilla_payment_events` (`UNIQUE`: `uniq_event_id`, `KEY idx_intent_id`)
   - `carmilla_payment_refunds` (`UNIQUE`: `uniq_refund_id`, `uniq_refund_idem`)
   - `carmilla_payment_settlements` (`UNIQUE`: `uniq_settlement_id`, `uniq_intent_batch(intent_id, batch_id)`)
   - `carmilla_payment_outbox` (`UNIQUE`: `uniq_effect_key`, `KEY idx_outbox_status`)
   - `carmilla_wallet_accounts` (`PRIMARY KEY user_id`, `balance_irr`, `version`)
   - `carmilla_wallet_ledger` (`UNIQUE`: `uniq_ledger_key`, `KEY idx_wallet_user`)
2. **Migration Guarantees:**
   - Distributed option lock (`carmilla_payment_schema_lock`) + stale lock recovery + per-table resumable step checkpoints (`carmilla_payment_schema_checkpoints`).
   - Strict downgrade rejection (`incompatible_downgrade_rejected`).
   - Non-destructive `forward_fix()` that inspects `SHOW INDEX` and restores any missing `UNIQUE` constraint without dropping rows.
   - Guarded `rollback_schema(bool $confirm_opt_in, array $backup_metadata)` that refuses destructive table drop unless explicit opt-in and a pre-rollback backup snapshot (`export_backup_metadata()`) are supplied.

## Verification Commands & Results (Real MariaDB + Docker WordPress)
- Characterization run BEFORE implementation: `test-payment-schema-003.php` -> exit `1` (`PaymentSchemaMigration missing.`).
- PHP lint (`php -l`) on `PaymentSchemaMigration.php` and `Carmilla_Kernel.php` -> `0` errors.
- `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-schema-003.php` (run from both Plugin and Theme paths):
  - **`P05-PAYMENT-DATA-003: 26 passed, 0 failed.`** (exit `0`)
  - Covered fault injection/checkpoint recovery, real MariaDB `UNIQUE` duplicate rejections (`idempotency_key`, `(provider_id, provider_ref)`, `(intent_id, batch_id)`, `effect_key`, `ledger_key`), index forward-fix without data loss, downgrade rejection, guarded rollback refusal without snapshot, and parity across `Theme-only`, `Plugin-only (Twenty Twenty-Four)`, and `Co-install`.
- `test-payment-core-002.php` -> **`55 passed, 0 failed.`**
- `test-schema-runner-003.php` -> **`ALL P04-WPPLUGIN-CODE-003 ACCEPTANCE TESTS PASSED!`**
- `verify-all-phase04-real-wp.php` -> **`ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!`**
- `node tools/wordpress-packaging/test-sku-packager.cjs` -> **`14 passed, 0 failed.`**
- Verified `PaymentSchemaMigration.php` is present inside both `theme-commerce.zip` and `plugin-commerce.zip`.

## Next Step
- `P05-PAYMENT-CODE-004` (Woo gateway base با HPOS/Blocks و capability-driven UI) transitioned to `READY` in `docs/tasks.md` and `docs/tasks/P05-PAYMENT-CODE-004.md`.
