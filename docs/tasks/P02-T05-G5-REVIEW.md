# P02-T05-G5-REVIEW — بازبینی موردی ۱۶ هشدار `G5-PAYMENT-SETTLEMENT`

- **وضعیت:** `DONE`
- **نوع:** `AI` (بازبینی فنی + اجرای واقعی `test-settlement-ledger-013.php` و پروب تکمیلی در Docker)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G1-REVIEW` (`DONE`) و `P02-T05-DIRECTQUERY-REVIEW-20261226` (`DQ-011`..`DQ-026`)
- **فایل‌های مجاز:**
  - فقط خواندن `wordpress/packages/carmilla-core/inc/Payment/SettlementLedgerService.php` و `wordpress/packages/carmilla-core/tests/test-settlement-ledger-013.php`
  - ایجاد/به‌روزرسانی فقط این کارت، ردیف صف در `docs/tasks.md` و شواهد زیر `docs/evidence/P02-T05-G5-REVIEW/`
- **خارج از دامنه:**
  - تغییر کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک `P02-T05`، `ruleset` و PR `#37`

## معیار پذیرش

1. تطبیق خط‌به‌خط دقیق ۱۶ ردیف `DQ-011` تا `DQ-026` با `SettlementLedgerService.php` (فایل، خط، ستون، قاعده و عبارت واقعی).
2. ساخت ZIP از `HEAD` با `wordpress/build-bridge-zip.sh` و ثبت SHA-256، نصب و فعال‌سازی در Docker دورریختنی (`WP 6.4.3` / `PHP 8.1` / `MariaDB 10.6`).
3. اجرای واقعی `test-settlement-ledger-013.php` و ذخیرهٔ کد خروج، تعداد assertionها و خروجی خام پاک‌سازی‌شده.
4. اجرای پروب تکمیلی در همان محیط دورریختنی برای پوشش شاخه‌های `import_csv()` (`intent_id`، `provider_authority`، `order_id`)، ثبت رویداد `events` (`DQ-026`)، تعارض `IDEMPOTENCY_CONFLICT` (`409`) و هم‌زمانی دوپردازشی `record_settlement()`.
5. ثبت جدول ۱۶ ردیفی با طبقه‌بندی سه‌حالتی صادقانه در `docs/evidence/P02-T05-G5-REVIEW/` و پاک‌سازی کامل کانتینرها.

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** هر **۱۶ ردیف** (`DQ-011` تا `DQ-026`) خط‌به‌خط با `SettlementLedgerService.php` تطبیق داده شد (`HEAD = de116ce443d5f0078ff786056c7732f62f2a9249`).
- **اجرای Docker دورریختنی (`WP 6.4.3` / `PHP 8.1.27` / `MariaDB 10.6.28` / `PACKED=164` / `SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`):**
  - `test-settlement-ledger-013.php`: **`exitCode=0`** (`15 passed, 0 failed`).
  - پروب تکمیلی (`g5_probe.php` + `g5_worker.php`): **`exitCode=0`** (`pass=true`) — پوشش `import_by_intent_id`، `import_by_provider_authority`، `import_by_order_id`، `IDEMPOTENCY_CONFLICT (409)`، ثبت `events` (`1`) و هم‌زمانی دوپردازشی `record_settlement()` (`worker1 conn_id=12 ok=true`، `worker2 conn_id=14 LOCK_CONTENTION 423`، `after_release_ok=true`، `replay_duplicate=true`، `settlement_rows=1`، `settled_event_rows=1`).
- **طبقه‌بندی نهایی:** **۱۶ مورد پیشنهاد استثنای ضروری** | **۰ پیشنهاد اصلاح سورس** | **۰ شواهد ناکافی**.
- **شواهد:** [summary.md](../evidence/P02-T05-G5-REVIEW/summary.md) و [docker_test_report.json](../evidence/P02-T05-G5-REVIEW/docker_test_report.json).
- **محدودیت رعایت‌شده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37` تغییر نکردند.
