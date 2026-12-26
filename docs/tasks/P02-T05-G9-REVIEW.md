# P02-T05-G9-REVIEW — بازبینی موردی ۱۷ هشدار `G9-USER-INTEGRITY-DELETION`

- **وضعیت:** `DONE`
- **نوع:** `AI` (بازبینی فنی + آزمون واقعی Docker)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-DIRECTQUERY-REVIEW-20261226` (تولید جدول ۱۷ ردیفی `DQ-238`..`DQ-254`)
- **فایل‌های مجاز:**
  - فقط خواندن `wordpress/carmilla-bridge/includes/class-cb-managed-user-deletion.php` و `wordpress/carmilla-bridge/tests/smoke-managed-user-deletion-real-wp.php`
  - ایجاد/به‌روزرسانی فقط این کارت، ردیف متناظر در `docs/tasks.md` و شواهد زیر `docs/evidence/P02-T05-G9-REVIEW/`
- **خارج از دامنه (ممنوع در این کارت):**
  - هرگونه تغییر در کد تولیدی
  - هرگونه افزودن `suppress`، `allowlist` یا تغییر در `tools/code-quality/check_plugin_check_baseline.cjs`
  - تغییر تیک `P02-T05`، رأی گیت، `ruleset` یا PR `#37`

## معیار پذیرش

1. تطبیق خط‌به‌خط دقیق ۱۷ ردیف `DQ-238` تا `DQ-254` با `class-cb-managed-user-deletion.php` در `HEAD`.
2. اجرای واقعی `smoke-managed-user-deletion-real-wp.php` در محیط Docker دورریختنی مطابق `wordpress-integration.yml` (`PHP 8.1` / `WP 6.4.3` / `MariaDB 10.6`).
3. اجرای پروب‌های هدفمند دورریختنی برای پوشش دقیق ادعاهای تراکنشی: `wp_comments` dependency، rollback پس از خطا، و قفل هم‌زمانی `FOR UPDATE` با دو اتصال مستقل MariaDB.
4. ثبت جدول کامل ۱۷ ردیفی با نتیجهٔ سه‌حالتی («پیشنهاد استثنای ضروری»، «پیشنهاد اصلاح سورس»، «شواهد ناکافی») در `docs/evidence/P02-T05-G9-REVIEW/`.

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** هر **۱۷ ردیف** (`DQ-238` تا `DQ-254`) خط‌به‌خط با `class-cb-managed-user-deletion.php` تطبیق داده شد و در محیط Docker دورریختنی (`WP 6.4.3 / PHP 8.1.27 / MariaDB 10.6.28`) هم `smoke-managed-user-deletion-real-wp.php` (`code=0`) و هم ۳ پروب هدفمند (`comment_dependency`, `rollback_atomicity`, `concurrent_for_update_lock` با `errno=1205`) پاس شدند.
- **نتیجهٔ طبقه‌بندی:** ۱۷ مورد **پیشنهاد استثنای ضروری** | ۰ اصلاح سورس | ۰ شواهد ناکافی.
- **شواهد:** [summary.md](../evidence/P02-T05-G9-REVIEW/summary.md) و [docker_test_report.json](../evidence/P02-T05-G9-REVIEW/docker_test_report.json).
- **محدودیت رعایت‌شده:** هیچ تغییری در کد تولیدی، گیت `check_plugin_check_baseline.cjs`، تیک `P02-T05` یا PR `#37` اعمال نشد.
