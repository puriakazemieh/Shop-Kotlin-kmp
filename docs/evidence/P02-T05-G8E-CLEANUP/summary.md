# شواهد حذف شاخه‌های قدیمی غیرقابل‌دسترس — `P02-T05-G8E-CLEANUP` (`DQ-259` تا `DQ-278`)

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت پایه:** `5a89e91e5159971565670fa6e8ff3631029f431b`
- **فایل تغییرکرده:** `wordpress/carmilla-bridge/includes/class-cb-clinic-controller.php` (`+2 / -118` خط — فقط داخل متدهای `book()` و `cancel()`)
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_8897334945b3_`
- **بستهٔ ZIP اصلاح‌شده:** `PACKED=164` | **`SHA-256`:** `d9878262058f7eee28b013965fc88d565d80b65a1d0679ec086b34148ca4adc7`
- **پاک‌سازی محیط:** `{"wp":0,"db":0}` | **`php -l`:** `exitCode=0` (`No syntax errors detected`)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. تغییر اعمال‌شده
- در `Carmilla_Bridge_Clinic_Controller::book()` (خطوط قدیم `226-299`) و `::cancel()` (خطوط قدیم `314-354`)، شاخه‌های SQL غیرقابل‌دسترس حذف شدند و در غیاب `AppointmentBookingService` دقیقاً مثل `register_routes()` مقدار fail-closed **`$this->disabled_feature()` (`403 FEATURE_DISABLED`)** برمی‌گردد.
- امضای متدها، تفویض به `AppointmentBookingService`، متد `booked_slot_times()` (`DQ-257`/`DQ-258`)، متد `appointment_dto()` و `class_alias('CB_Clinic_Controller')` کاملاً حفظ شدند.

---

## ۲. نتایج آزمون واقعی روی بستهٔ اصلاح‌شده در Docker

| بررسی | کد خروج | نتیجه |
| :--- | :---: | :--- |
| **`php -l` روی فایل داخل بسته** | **`0`** | `No syntax errors detected` |
| **بررسی حذف الگوهای SQL قدیمی** | **`0`** | **`remainingLegacySqlCount=0`** |
| **رجیستری REST** | **`0`** | `POST /api/clinic/appointments` → `AppointmentBookingRestController::book` / `cancel` → `::cancel` |
| **رزرو زنده (`POST /api/clinic/appointments`)** | **`0`** | **`HTTP 201`**, `before_lock=0 → after_lock=1` (`appointment_id=6`) |
| **لغو زنده (`POST /api/clinic/appointments/6/cancel`)** | **`0`** | **`HTTP 200`**, `after_lock=0`, `status=CANCELLED` |
| **تکرار لغو زنده** | **`0`** | **`HTTP 200`**, `after_lock=0` (بدون اثر تکراری) |
| **`smoke-booking-cancel-atomic-real-wp.php`** | **`0`** | `6/6 PASS` (`Failures: 0.`) |
| **`smoke-booking-atomic-real-wp.php` (نسخهٔ backtick-aware)** | **`0`** | `7/7 PASS` (`Failures: 0.`) |
| **اجرای گیت فعلی روی گزارش شبیه‌سازی‌شده پس از حذف** | **`1` (مورد انتظار)** | **`removedCount=20`**، **`outOfPolicy=88`** (`108 → 88`، `matchedHistorical=73`, `matchedOwner215=215`) |

> **محدودیت شفاف اسکن `Plugin Check`:** به دلیل قطع TLS در اتصال شبکهٔ محلی به `github.com`/`wordpress.org` (مشابه خطای قبلی `SSL_ERROR_SYSCALL`)، اسکن زندهٔ `WordPress Plugin Check 2.1.0` روی ZIP جدید در این محیط محلی قابل اجرا نبود؛ بنابراین حذف کامل ۲۰ عبارت در سورس بسته‌بندی‌شده (`remainingLegacySqlCount=0`) و اجرای گیت فعلی روی گزارش هم‌نسخهٔ `5545a2c6` با حذف همان ۲۰ کلید (`outOfPolicy: 108 → 88`) ثبت شد. اسکن زندهٔ نهایی روی PR `#37` انجام خواهد شد.

---

## ۳. جدول ۲۰ ردیف حذف‌شده (`DQ-259` تا `DQ-278`)

| شناسه | محل قدیم (`class-cb-clinic-controller.php`) | قاعده | اصلاح | وضعیت در سورس جدید |
| :--- | :---: | :--- | :--- | :---: |
| `DQ-259` | `246:20` | `DirectQuery` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-260` | `246:20` | `NoCaching` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-261` | `258:14` | `DirectQuery` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-262` | `264:25` | `DirectQuery` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-263` | `269:17` | `DirectQuery` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-264` | `287:18` | `DirectQuery` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-265` | `288:23` | `DirectQuery` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-266` | `288:23` | `NoCaching` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-267` | `293:18` | `DirectQuery` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-268` | `296:13` | `DirectQuery` | حذف شاخهٔ قدیمی `book()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-269` | `325:20` | `DirectQuery` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-270` | `325:20` | `NoCaching` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-271` | `337:14` | `DirectQuery` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-272` | `342:21` | `DirectQuery` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-273` | `342:21` | `NoCaching` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-274` | `345:23` | `DirectQuery` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-275` | `345:23` | `NoCaching` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-276` | `348:27` | `DirectQuery` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-277` | `349:18` | `DirectQuery` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |
| `DQ-278` | `352:13` | `DirectQuery` | حذف شاخهٔ قدیمی `cancel()` | **حذف‌شده (۰ باقی‌مانده)** |

---

## ۴. جمع‌بندی
- **یافته‌های واقعاً حذف‌شده از سورس:** **`20` مورد** (`DQ-259` تا `DQ-278`) — `remainingLegacySqlCount=0`
- **یافته‌های باقی‌ماندهٔ خارج از سیاست (شبیه‌سازی گزارش هم‌نسخه):** **`88` مورد** (`10` `G8B` + `2` `G8C` + `76` سایر گروه‌ها)
- **موارد دست‌نخورده:** `booked_slot_times()` (`DQ-257`, `DQ-258`)، `appointment_dto()`، گیت `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset` و PR `#37`.
