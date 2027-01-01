# Documentation Summary / خلاصه مستندات: P10-WPPLUGIN-DOC-005

- **Task ID / شناسه تسک:** P10-WPPLUGIN-DOC-005
- **Date / تاریخ:** 2026-09-06
- **Artifact / فایل:** `wordpress/carmilla-bridge/carmilla-bridge.php`, `wordpress/carmilla-bridge/README.md`

## Verification / اعتبارسنجی
1. **هدرهای افزونه:** ثبت هدرهای نسخه 1.0.0 و لایسنس GPL-2.0 در `carmilla-bridge.php`.
2. **راهنما و عیب‌یابی:** ثبت راهنمای کامل نصب، تنظیمات سرویس‌دهندگان پیامک/ایمیل، درون‌ریزی و حل مشکلات در `README.md`.

## Status / وضعیت
- **Final Status / وضعیت نهایی:** DONE (تکمیل شده)

## ۲۰۲۶-۱۲-۳۰ · بازبینی مستقل فنی

مبنای 93d33d42. با دستور README و SKU پایه، هش b4d945aa51dc66ada91e07a6c2d8b733379b83a6c24bd433e953f3dd564a86a0 به دست آمد. در کپی دورریختنی وردپرس 6.4.3، با پیشوند جدول تازه و wp_install، Twenty Twenty-Four انتخاب و فقط ZIP افزونه با activate_plugin فعال شد. Kernel=1 و rest_do_request روی /carmilla/v1/client-manifest برابر ۲۰۰ بود. HTTP جداگانه طبق AUDIT-P10-ZIP اجرا شد. مسیر ارائه‌دهنده و انتقال با Integrations و Import_Command و نتایج AUDIT-P06 و AUDIT-P07 تطبیق داده شد. هیچ پیام بیرونی ارسال نشد.
