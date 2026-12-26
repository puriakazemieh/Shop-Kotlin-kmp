# P02-T05-G7-REVIEW — بازبینی موردی ۲۱ هشدار `G7-PAYMENT-SCHEMA-DDL`

- **وضعیت:** `DONE`
- **نوع:** `AI` (بازبینی فنی + اجرای واقعی `test-payment-schema-003.php` و پروب تکمیلی `HostAdoptionService` و `SchemaRunner` در Docker)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G5-REVIEW` (`DONE`) و `P02-T05-DIRECTQUERY-REVIEW-20261226` (`DQ-040`..`DQ-048`, `DQ-188`..`DQ-199`)
- **فایل‌های مجاز:**
  - فقط خواندن `PaymentSchemaMigration.php`، `HostAdoptionService.php`، `SchemaRunner.php` و `test-payment-schema-003.php`
  - ایجاد/به‌روزرسانی فقط این کارت، ردیف صف در `docs/tasks.md` و شواهد زیر `docs/evidence/P02-T05-G7-REVIEW/`
- **خارج از دامنه:**
  - تغییر کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک `P02-T05`، `ruleset` و PR `#37`

## معیار پذیرش

1. تطبیق خط‌به‌خط دقیق ۲۱ ردیف `DQ-040`..`DQ-048` و `DQ-188`..`DQ-199` با سه فایل سورس در `HEAD`.
2. بسته‌بندی ZIP مطابق قواعد `wordpress/build-bridge-zip.sh` و ثبت SHA-256، نصب و فعال‌سازی در Docker دورریختنی (`WP 6.4.3` / `PHP 8.1` / `MariaDB 10.6`).
3. اجرای واقعی `test-payment-schema-003.php` (همهٔ `theme` / `plugin` / `co-install` فقط با در دسترس بودن همان میزبان؛ در محیط plugin-only حداقل تست‌های schema، UNIQUE key، `forward_fix`، downgrade rejection و guarded rollback و گزارش صریح محدودیت میزبان theme).
4. اجرای پروب تکمیلی در همان محیط Docker برای پوشش واقعی:
   - `PaymentSchemaMigration::export_backup_metadata()` (مقادیر دقیق `row_counts`)
   - `HostAdoptionService::compute_domain_snapshot()` (`DQ-188`..`DQ-193`) با دادهٔ ساختگی `cb_course` و `cb_bookings`
   - `SchemaRunner::migrate()` (`DQ-194`..`DQ-199`) با تزریق خطا در `1.0.3_insert_seed_beta`، ادامه از checkpoint و تکرار idempotent
5. ثبت جدول ۲۱ ردیفی با طبقه‌بندی سه‌حالتی صادقانه در `docs/evidence/P02-T05-G7-REVIEW/` و پاک‌سازی کامل کانتینرها.

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** هر **۲۱ ردیف** (`DQ-040`..`DQ-048` و `DQ-188`..`DQ-199`) خط‌به‌خط با سه فایل سورس در `HEAD = bc846525c613d629825876948dafd27347092de5` تطبیق داده شد (بدون اختلاف خط/ستون).
- **اجرای Docker دورریختنی (`WP 6.4.3` / `PHP 8.1.27` / `MariaDB 10.6.28` / `PACKED=164` / `SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`):**
  - `test-payment-schema-003.php`: **`exitCode=0`** (`26 passed, 0 failed`).
  - پروب تکمیلی (`g7_probe.php`): **`exitCode=0`** (`pass=true`) — پوشش `SchemaRunner::run_migrations()` (`alpha:1, beta:0` → resume `1,1` → rerun `1,1`)، `HostAdoptionService::compute_domain_snapshot()` (`course=1`, `bookings: 1 -> 2`, `fresh_read_delta_ok=true`) و `PaymentSchemaMigration::export_backup_metadata()` (`outbox_count=1`, `has_all_7_counts=true`).
- **طبقه‌بندی نهایی:** **۲۱ مورد پیشنهاد استثنای ضروری** | **۰ پیشنهاد اصلاح سورس** | **۰ شواهد ناکافی**.
- **شواهد:** [summary.md](../evidence/P02-T05-G7-REVIEW/summary.md) و [docker_test_report.json](../evidence/P02-T05-G7-REVIEW/docker_test_report.json).
- **محدودیت رعایت‌شده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37` تغییر نکردند.
