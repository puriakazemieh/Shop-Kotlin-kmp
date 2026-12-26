# P02-T05-G8D-LEGACY-CTRL — بازبینی موردی ۲۰ هشدار `DQ-259` تا `DQ-278` (کنترلر کلینیک)

- **وضعیت:** `BLOCKED` (منتظر تکمیل `P02-T05-G8C-SLOTS`)
- **نوع:** `AI` (بازبینی فنی + آزمون واقعی مسیرهای رزرو/لغو کنترلر در Docker)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G8C-SLOTS` (`BLOCKED` — هنوز تکمیل نشده)
- **دامنهٔ شناسه‌ها:** `DQ-259` تا `DQ-278` (`wordpress/carmilla-bridge/includes/class-cb-clinic-controller.php:246-352`)
- **خارج از دامنه:**
  - تغییر کد تولیدی، گیت `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset` و PR `#37`

## معیار پذیرش

1. تطبیق خط‌به‌خط ۲۰ شناسه (`DQ-259` تا `DQ-278`) با `class-cb-clinic-controller.php` در `HEAD` و تعیین دقیق اینکه هر مسیر فعال است یا کد legacy/تکراری نسبت به `AppointmentBookingService`.
2. آزمون واقعی مسیرهای رزرو و لغو در کنترلر (در صورت فعال‌بودن) یا ثبت مستند پیشنهاد اصلاح/حذف کد مرده در Docker دورریختنی.
3. ثبت جدول ۲۰ ردیفی با تصمیم موردی و پیوند شاهد مستقل در `docs/evidence/P02-T05-G8D-LEGACY-CTRL/`.

## Completion record

- در انتظار احراز پیش‌نیاز `P02-T05-G8C-SLOTS`.
