# P02-T05-G8C-SLOTS — بازبینی موردی ۲ هشدار `DQ-257` و `DQ-258` (خواندن اسلات‌های رزروشده)

- **وضعیت:** `DONE`
- **نوع:** `AI` (بازبینی فنی + آزمون خواندن تازهٔ اسلات‌ها در Docker)
- **اندازه:** `S`
- **پیش‌نیازها:** `P02-T05-G8B-CANCEL` (`READY` — هنوز تکمیل نشده)
- **دامنهٔ شناسه‌ها:** `DQ-257`, `DQ-258` (`wordpress/carmilla-bridge/includes/class-cb-clinic-controller.php:94`)
- **خارج از دامنه:**
  - تغییر کد تولیدی، گیت `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset` و PR `#37`

## معیار پذیرش

1. تطبیق دقیق `DQ-257` و `DQ-258` با `class-cb-clinic-controller.php` در `HEAD` و بررسی جداگانهٔ نیاز به `DirectQuery` و `NoCaching`.
2. آزمون واقعی خواندن تازه در Docker دورریختنی: اجرای مسیر خواندن اسلات‌ها، سپس انجام رزرو یا لغو از ورودی عادی محصول، و بررسی اینکه اولین پاسخ بعدی تغییر را نشان می‌دهد.
3. ثبت جدول ۲ ردیفی با تصمیم موردی و پیوند شاهد مستقل در `docs/evidence/P02-T05-G8C-SLOTS/`.

## Completion record

- **تاریخ تکمیل:** ۲۶ دسامبر ۲۰۲۶
- **نتیجه:** آزمون واقعی سه‌مرحله‌ای در Docker دورریختنی (`WP 6.4.3` / `PHP 8.1.27` / `MariaDB 10.6.28` / `PACKED=164` / `persistent_object_cache=null`) با **`exitCode=0`** (`all_pass: true`) اجرا شد: قبل از رزرو (`slot_count=1, present=true` در هر دو خواندن اول و تکراری)، بلافاصله بعد از رزرو `201` (`slot_count=0, present=false`)، بلافاصله بعد از لغو `200` (`slot_count=1, present=true`) — هم روی متد کنترلر `CB_Clinic_Controller::therapist_detail()` و هم روی مسیر زندهٔ REST.
- **تصمیم مستقل:** **`DQ-257`** (`DirectQuery`) = **پیشنهاد استثنای ضروری** | **`DQ-258`** (`NoCaching`) = **پیشنهاد اصلاح سورس** (ابطال کش `booked_slots_<tid>` از قبل در `book()`/`cancel()` وجود دارد).
- **شواهد:** [summary.md](../evidence/P02-T05-G8C-SLOTS/summary.md) و [docker_test_report.json](../evidence/P02-T05-G8C-SLOTS/docker_test_report.json).
- **محدودیت رعایت‌شده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37` تغییر نکردند.
