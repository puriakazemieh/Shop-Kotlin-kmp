# P02-T05-G8D-LEGACY-CTRL — بازبینی موردی ۲۰ هشدار `DQ-259` تا `DQ-278` (کنترلر کلینیک)

- **وضعیت:** `DONE`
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

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** در رجیستری زندهٔ REST محیط Docker دورریختنی (`WP 6.4.3` / `PHP 8.1.27` / `MariaDB 10.6.28` / `PACKED=164`) ثابت شد **`legacy_controller_registered_for_book_or_cancel = false`** و هر سه عملیات رزرو (`201`, `0->1`)، لغو (`200`, `1->0`, `CANCELLED`) و تکرار لغو (`200`, `0->0`, `CANCELLED`) توسط **`Carmilla\Core\Clinic\AppointmentBookingRestController`** اجرا شدند. حتی در غیاب Shared Core نیز `register_routes()` فقط `disabled_feature` (`403`) ثبت می‌کند و در `book()`/`cancel()` نیز early-return به `AppointmentBookingService` وجود دارد.
- **تصمیم ۲۰ هشدار (`DQ-259` تا `DQ-278`):** **`20` پیشنهاد اصلاح سورس** (حذف کد غیرقابل‌دسترس/تکراری) | **`0` پیشنهاد استثنای ضروری** | **`0` شواهد ناکافی**.
- **شواهد:** [summary.md](../evidence/P02-T05-G8D-LEGACY-CTRL/summary.md) و [docker_test_report.json](../evidence/P02-T05-G8D-LEGACY-CTRL/docker_test_report.json).
- **محدودیت رعایت‌شده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37` تغییر نکردند.
