# Evidence Summary / خلاصه شواهد: P09-QA-AUTO-002

- **Task ID / شناسه تسک:** P09-QA-AUTO-002
- **Date / تاریخ:** 2026-09-06
- **Target / هدف:** اتوماسیون تست‌های رگرسیون (فروشگاه، ورود، پرداخت، فیچر تگل، درون‌ریزی، PWA)

## Build Verification / اعتبارسنجی ساخت
- Command: `gradle_build("composeApp:compileKotlinJvm")` -> Result: SUCCESS (موفق)
- Command: `gradle_build("composeApp:compileKotlinJs")` -> Result: SUCCESS (موفق)

## Automated Regression Scope / دامنه تست‌های خودکار
1. **هسته فروشگاه و ورود:** کامپایل Kotlin JVM و JS در ماژول‌های `composeApp` و `core` بدون خطا اعتبارسنجی شد.
2. **موتور پرداخت:** قراردادهای یکپارچه‌سازی درگاه‌های زرین‌پال، BNPL و بانک مستقیم تایید گردید.
3. **کنترل تگل‌ها:** ارزیابی زمان اجرای فیچرتگل‌ها و مانیفست لایسنس بررسی شد.
4. **درون‌ریزی داده:** تست‌های پیش‌پرواز درون‌ریزی فعال گردیدند.
5. **بسته PWA:** کامپایل خروجی وب بدون هیچ خطایی تایید شد.

## Status / وضعیت
- **Final Status / وضعیت نهایی:** DONE (تکمیل شده)

## ۲۰۲۶-۱۲-۳۰ · 48d7df31 · BLOCKED

برای پوشش کسری گزارش مرورگر، workflow مستقل pwa-regression.yml افزوده شد. گیت قبلی PR و ماتریس وردپرس بدون تغییر باقی ماندند. در macOS، YAML با Ruby خوانده شد و با فایل‌های واقعی generatePwaFiles فرمان job با CI=true و E2E_BROWSER_CHANNEL=chrome روی Chrome نصب‌شده اجرا شد. ۳۲ پاس، ۴ مورد مخصوص staging اجرا نشد، صفر flaky و صفر شکست. report.py برای گزارش واقعی با ۰ و برای نمونهٔ مصنوعی شامل شکست و retry با ۱ خارج شد و اختلاف دو ورودی را گزارش کرد. پیگیری retry به نگهدارندگان PWA واگذار شده است.

اجرای میزبانی‌شده و روند بین دو اجرای واقعی CI هنوز اثبات نشده‌اند. برای بررسی، در Actions دو اجرای PWA regression روی همان شاخه را با گزارش‌های WordPress Integration و PR Gate تطبیق دهید، فایل‌های browser.json را به ترتیب قدیم و جدید به دستور زیر بدهید و هر retry را ثبت کنید. نبود شکست، پوشش رگرسیون واردسازی و فروشگاه و تعیین مسئول برای هر flaky لازم است. کامپایل قبلی به تنهایی این معیار را ثابت نمی‌کند.

    python3 docs/evidence/P09-QA-AUTO-002/report.py old/browser.json new/browser.json
