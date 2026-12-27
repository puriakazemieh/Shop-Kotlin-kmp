# P02-T05-G8B-CANCEL — بازبینی موردی ۱۰ هشدار `DQ-210` تا `DQ-219` (مسیر لغو رزرو)

- **وضعیت:** `DONE`
- **نوع:** `AI` (بازبینی فنی + آزمون واقعی مسیر لغو رزرو در Docker)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G8-REVIEW` (`DONE`)
- **دامنهٔ شناسه‌ها:** `DQ-210`, `DQ-211`, `DQ-212`, `DQ-213`, `DQ-214`, `DQ-215`, `DQ-216`, `DQ-217`, `DQ-218`, `DQ-219` (`wordpress/packages/carmilla-core/inc/Clinic/AppointmentBookingService.php:232-280`)
- **خارج از دامنه:**
  - تغییر کد تولیدی، گیت `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset` و PR `#37`

## معیار پذیرش

1. تطبیق خط‌به‌خط دقیق هر ۱۰ شناسه (`DQ-210` تا `DQ-219`) با سورس `AppointmentBookingService.php` در `HEAD` (فایل، خط، ستون، قاعده و عبارت واقعی) و بررسی جداگانهٔ نیاز به `DirectQuery` و `NoCaching`.
2. ساخت ZIP از `HEAD` مطابق قواعد `wordpress/build-bridge-zip.sh` و ثبت `SHA-256`، نصب و فعال‌سازی در محیط WordPress/MariaDB دورریختنی با شبکه و دادهٔ ساختگی اختصاصی.
3. آزمون واقعی مسیر لغو رزرو از ورودی عادی سرویس/REST: ایجاد رزرو معتبر، لغو آن، بررسی وضعیت رزرو و آزادشدن اسلات قبل و بعد.
4. آزمون واقعی تکرار لغو (idempotency / رفتار رد یا بی‌اثر بودن) و بررسی عدم حذف یا تغییر ناقص.
5. اثبات واقعی ورود به شاخهٔ `ROLLBACK` از مسیر سرویس (با تزریق خطای کنترل‌شده در محیط آزمایشی، بدون تغییر کد تولیدی) و ثبت مقادیر قبل و بعد در دیتابیس.
6. ثبت جدول ۱۰ ردیفی با نتیجه، دلیل فنی، assertion مرتبط و پیوند شاهد مستقل برای هر هشدار در `docs/evidence/P02-T05-G8B-CANCEL/` (طبقه‌بندی سه‌حالتی: «پیشنهاد استثنای ضروری» / «پیشنهاد اصلاح سورس» / «شواهد ناکافی») و پاک‌سازی کامل محیط دورریختنی.

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** هر ۱۰ شناسه (`DQ-210` تا `DQ-219`) با `AppointmentBookingService.php:232-280` تطبیق داده شد و ۵ سناریوی واقعی در Docker دورریختنی (`WP 6.4.3` / `PHP 8.1.27` / `MariaDB 10.6.28` / `PACKED=164` / `SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`) با **`exitCode=0`** (`all_pass: true`) پاس شدند (`engine_unreadable`, `engine_unsupported`, `rollback_slot_release_failure` با `rollback_seen=true` و `PENDING/1`, `healthy_cancel` با `commit_seen=true` و `CANCELLED/0`, `repeat_cancel_idempotent` با `CANCELLED/0`).
- **طبقه‌بندی نهایی:** **۱۰ مورد پیشنهاد استثنای ضروری** | **۰ پیشنهاد اصلاح سورس** | **۰ شواهد ناکافی**.
- **شواهد:** [summary.md](../evidence/P02-T05-G8B-CANCEL/summary.md) و [docker_test_report.json](../evidence/P02-T05-G8B-CANCEL/docker_test_report.json).
- **محدودیت رعایت‌شده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37` تغییر نکردند.
