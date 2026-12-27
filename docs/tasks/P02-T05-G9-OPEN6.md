# P02-T05-G9-OPEN6 — آزمون واقعی هم‌زمانی و ۴ شاخهٔ `ROLLBACK` در `G9-USER-INTEGRITY-DELETION`

- **وضعیت:** `DONE`
- **نوع:** `AI` (آزمون واقعی مسیر `$svc->delete()` در Docker دورریختنی)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G9-REVIEW` (`DONE`) و `docs/evidence/P02-T05-G9-REVIEW/decision.md`
- **فایل‌های مجاز:**
  - فقط خواندن `wordpress/carmilla-bridge/includes/class-cb-managed-user-deletion.php`
  - ایجاد/به‌روزرسانی فقط این کارت، ردیف صف در `docs/tasks.md` و شواهد زیر `docs/evidence/P02-T05-G9-OPEN6/`
- **خارج از دامنه:**
  - تغییر کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک `P02-T05`، کارت `P02-T05-G9-REVIEW`، قواعد شاخه و PR `#37`

## معیار پذیرش

1. آزمون هم‌زمانی **دو پردازش مستقل PHP** روی مسیر واقعی `$svc->delete()` با دو `CONNECTION_ID()` مستقل و ثبت هم‌پوشانی زمانی بدون تکیه صرف به `sleep` (`DQ-239`, `DQ-240`).
2. اجرای واقعی هر ۴ شاخهٔ `ROLLBACK` داخل `$svc->delete()` (`DQ-241` خط ۵۸، `DQ-242` خط ۶۰، `DQ-248` خط ۶۶، `DQ-250` خط ۷۱) با بررسی دقیق مقادیر قبل و بعد از `ROLLBACK` در MariaDB.
3. ثبت گزارش خام پاک‌سازی‌شده و جدول ۶ ردیفی تصمیم در `docs/evidence/P02-T05-G9-OPEN6/`.

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** هر **۶ مورد باز** (`DQ-239`, `DQ-240`, `DQ-241`, `DQ-242`, `DQ-248`, `DQ-250`) از مسیر واقعی `$svc->delete()` در Docker دورریختنی (`WP 6.4.3 / PHP 8.1.27 / MariaDB 10.6.28`) اجرا و با **`RESULT_CODE=0` (`all_pass: true`)** تأیید شدند (`worker1 conn_id=9 deleted`, `worker2 conn_id=11 unavailable`, `rollbacks=1` برای هر ۴ شاخه و بازگشت کامل `user=1 / meta=1`).
- **نتیجهٔ طبقه‌بندی:** ۶ مورد **پیشنهاد استثنای ضروری** | ۰ اصلاح سورس | ۰ شواهد ناکافی.
- **شواهد:** [summary.md](../evidence/P02-T05-G9-OPEN6/summary.md) و [docker_test_report.json](../evidence/P02-T05-G9-OPEN6/docker_test_report.json).
- **محدودیت رعایت‌شده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک `P02-T05`، کارت G9 و PR `#37` تغییر نکردند.
