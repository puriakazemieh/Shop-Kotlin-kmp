# P02-T05-G8C-SLOTS — بازبینی موردی ۲ هشدار `DQ-257` و `DQ-258` (خواندن اسلات‌های رزروشده)

- **وضعیت:** `READY`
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

- در انتظار احراز پیش‌نیاز `P02-T05-G8B-CANCEL`.
