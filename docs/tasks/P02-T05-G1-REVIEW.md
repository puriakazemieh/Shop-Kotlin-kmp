# P02-T05-G1-REVIEW — بازبینی موردی ۲۳ هشدار `G1-PAYMENT-LOCK`

- **وضعیت:** `DONE`
- **نوع:** `AI` (بازبینی فنی + آزمون واقعی Docker و هم‌زمانی دوپردازشی)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G9-REVIEW` (`DONE`) و `P02-T05-DIRECTQUERY-REVIEW-20261226` (`DQ-058`..`DQ-080`)
- **فایل‌های مجاز:**
  - فقط خواندن `wordpress/packages/carmilla-core/inc/Payment/PaymentLockIdempotencyService.php` و `wordpress/packages/carmilla-core/tests/test-payment-core-002.php`
  - ایجاد/به‌روزرسانی فقط این کارت، ردیف صف در `docs/tasks.md` و شواهد زیر `docs/evidence/P02-T05-G1-REVIEW/`
- **خارج از دامنه:**
  - تغییر کد تولیدی، گیت `check_plugin_check_baseline.cjs`، تیک `P02-T05`، `ruleset` و PR `#37`

## معیار پذیرش

1. تطبیق خط‌به‌خط دقیق ۲۳ ردیف `DQ-058` تا `DQ-080` با `PaymentLockIdempotencyService.php`.
2. اجرای واقعی `test-payment-core-002.php` در Docker دورریختنی (`WP 6.4.3` / `PHP 8.1` / `MariaDB 10.6`).
3. اجرای آزمون هم‌زمانی **دو پردازش مستقل PHP** روی مسیر واقعی `PaymentLockIdempotencyService::execute_deliver()` با یک `intent_id` ساختگی و اثبات `LOCK_CONTENTION` (HTTP `423`) و عدم ثبت اثر تکراری.
4. ثبت جدول کامل ۲۳ ردیفی با طبقه‌بندی سه‌حالتی صادقانه در `docs/evidence/P02-T05-G1-REVIEW/`.

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** هر **۲۳ ردیف** (`DQ-058` تا `DQ-080`) خط‌به‌خط با `PaymentLockIdempotencyService.php` تطبیق داده شد؛ `test-payment-core-002.php` (`55 passed, 0 failed`) و پروب هم‌زمانی **دو پردازش مستقل PHP** (`worker1` `PROCESSED`, `worker2` `LOCK_CONTENTION 423`, `deliver_callback_invocations=1`, `outbox_rows=1`, `delivered_events=1`, `refund_rows=1`, `refunded_irr=50000`) در Docker دورریختنی پاس شدند.
- **نتیجهٔ طبقه‌بندی:** ۲۳ مورد **پیشنهاد استثنای ضروری** | ۰ اصلاح سورس | ۰ شواهد ناکافی.
- **شواهد:** [summary.md](../evidence/P02-T05-G1-REVIEW/summary.md) و [docker_test_report.json](../evidence/P02-T05-G1-REVIEW/docker_test_report.json).
- **محدودیت رعایت‌شده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، تیک `P02-T05`، کارت G9 و PR `#37` تغییر نکردند.
