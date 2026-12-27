# P02-T05-G8E-CLEANUP — حذف شاخه‌های غیرقابل‌دسترس رزرو/لغو در کنترلر قدیمی (`DQ-259` تا `DQ-278`)

- **وضعیت:** `DONE`
- **نوع:** `AI` (اصلاح کد محدود + آزمون واقعی Docker + بررسی حذف ۲۰ یافته از گزارش `Plugin Check` و گیت فعلی)
- **اندازه:** `S`
- **پیش‌نیازها:** `P02-T05-G8D-LEGACY-CTRL` (`DONE`, کامیت `5a89e91e`)
- **فایل‌های مجاز:**
  - `wordpress/carmilla-bridge/includes/class-cb-clinic-controller.php` (فقط حذف شاخه‌های غیرقابل‌دسترس داخل `book()` و `cancel()` و بازگشت fail-closed به `disabled_feature()`)
  - این کارت، ردیف صف در `docs/tasks.md` و شواهد زیر `docs/evidence/P02-T05-G8E-CLEANUP/`
- **خارج از دامنه:**
  - تغییر `booked_slot_times()` (`DQ-257`, `DQ-258`)، `appointment_dto()`، `class_alias`، گیت `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset` و PR `#37`

## معیار پذیرش

1. تحلیل اثر `GitNexus` و تأیید تمام فراخوان‌های `book()`/`cancel()` پیش از ویرایش.
2. حذف شاخه‌های قدیمی حاوی `DQ-259` تا `DQ-278` با حفظ امضای متدها، تفویض به `AppointmentBookingService` و پاسخ fail-closed `403 FEATURE_DISABLED` در غیاب Shared Core.
3. ساخت ZIP از کد اصلاح‌شده، نصب/فعال‌سازی در Docker دورریختنی (`WP 6.4.3` / `PHP 8.1.27` / `MariaDB 10.6.28`) و اثبات:
   - اتصال REST رزرو/لغو به `AppointmentBookingRestController::book` و `::cancel`
   - رزرو (`201`، `0→1`)، لغو (`200`، `1→0`, `CANCELLED`) و تکرار لغو (`200`، `0→0`)
   - بازگشت `403 FEATURE_DISABLED` از `disabled_feature()` در غیاب Shared Core (تأیید‌شده از مسیر واقعی)
4. اثبات حذف هر ۲۰ عبارت ایجادکنندهٔ `DQ-259`..`DQ-278` در سورس بسته‌بندی‌شده (`0` باقی‌مانده از این ۲۰ مورد) و اجرای `check_plugin_check_baseline.cjs` بدون تغییر allowlist/baseline، همراه با ثبت گزارش `Plugin Check` در صورت دسترسی به اسکنر یا ثبت شفاف محدودیت محیط.

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** شاخه‌های غیرقابل‌دسترس `DQ-259` تا `DQ-278` در `class-cb-clinic-controller.php` حذف شدند (`+2 / -118` خط، `remainingLegacySqlCount=0`). روی بستهٔ اصلاح‌شده (`PACKED=164`, `SHA-256: d9878262058f7eee28b013965fc88d565d80b65a1d0679ec086b34148ca4adc7`) در Docker دورریختنی: `php -l` (`0`)، رجیستری REST و اجرای زندهٔ رزرو (`201`, `0→1`)، لغو (`200`, `1→0`, `CANCELLED`) و تکرار لغو (`200`, `0→0`) روی `AppointmentBookingRestController`، تست `smoke-booking-cancel-atomic-real-wp.php` (`6/6 PASS`) و تست `smoke-booking-atomic-real-wp.php` backtick-aware (`7/7 PASS`) همگی پاس شدند.
- **گیت فعلی (روی گزارش شبیه‌سازی‌شده از `5545a2c6` پس از حذف ۲۰ کلید):** `removedCount=20`، **`outOfPolicy=88`** (`108 → 88`, `exit=1`, `matchedHistorical=73`, `matchedOwner215=215`). محدودیت نبود دسترسی محلی به `Plugin Check 2.1.0` برای اسکن زنده شفاف ثبت شد.
- **شواهد:** [summary.md](../evidence/P02-T05-G8E-CLEANUP/summary.md) و [docker_test_report.json](../evidence/P02-T05-G8E-CLEANUP/docker_test_report.json).
- **محدودیت رعایت‌شده:** گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37` تغییر نکردند.
