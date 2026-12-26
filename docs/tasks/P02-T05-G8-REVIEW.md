# P02-T05-G8-REVIEW — بازبینی موردی ۴۲ هشدار `G8-CLINIC-BOOKING-LOCK`

- **وضعیت:** `DONE`
- **نوع:** `AI` (بازبینی فنی + اجرای واقعی `smoke-booking-atomic-real-wp.php` و پروب backtick در Docker)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G7-REVIEW` (`DONE`) و `P02-T05-DIRECTQUERY-REVIEW-20261226` (۴۲ ردیف `G8-CLINIC-BOOKING-LOCK`)
- **خارج از دامنه:** تغییر کد تولیدی، تست‌های مخزن، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک `P02-T05`، `ruleset` و PR `#37`

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی:** `c9fab5cec9e80811c2aea22c7106726efc49c0a3`
- **نتیجهٔ Docker دورریختنی (`WP 6.4.3` / `PHP 8.1.27` / `MariaDB 10.6.28` / `PACKED=164` / `SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`):**
  - `smoke-booking-atomic-real-wp.php` (نسخهٔ اصلی): `exitCode=1` (`4 passed, 3 failed` — فقط به‌علت بررسی رشتهٔ بدون backtick در خط ۳۹ تست قدیمی پس از تبدیل به `%i` در `AppointmentBookingService::book()`).
  - پروب backtick-aware در `/tmp/`: **`exitCode=0`** (**`7 passed, 0 failed`** — اثبات تمام شاخه‌های `ROLLBACK` در `book()` شامل `engine_unreadable`, `engine_unsupported`, `post_insert`, `meta_insert`, `booking_update`, `healthy`, `duplicate slot 409`).
- **طبقه‌بندی صادقانه:** **`10` مورد پیشنهاد استثنای ضروری** (مسیر `book()`) | **`32` مورد شواهد ناکافی** (مسیرهای خارج از `book()` در `AppointmentBookingService.php` و `class-cb-clinic-controller.php`) | **`0` پیشنهاد اصلاح سورس**.
- **شواهد:** [summary.md](../evidence/P02-T05-G8-REVIEW/summary.md) و [docker_test_report.json](../evidence/P02-T05-G8-REVIEW/docker_test_report.json).
