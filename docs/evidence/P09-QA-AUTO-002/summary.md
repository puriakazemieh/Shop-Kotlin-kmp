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

## بررسی ۲۰۲۶-۱۲-۳۰ · P09-QA-AUTO-002 · BLOCKED

مرجع مخزن هنگام ثبت `d6789faf` روی macOS. بررسی محلی توسط Codex.

در macOS با Chrome 159 و Node 26.5.1 پس از ساخت کامل وب، دستورات زیر را از ریشه اجرا کردیم. در هر دو اجرا ۳۲ پاس، ۴ آزمون مخصوص staging خارج از اجرا، صفر flaky و صفر شکست ثبت شد. کد خروجی اسکریپت گزارش صفر و اختلاف شکست‌ها صفر بود. تست مستقل دو worker نیز پاس شد. مسئول بررسی retry نگهدارندگان PWA هستند.

    for n in 1 2; do
      CI=true E2E_BROWSER_CHANNEL=chrome PLAYWRIGHT_JSON_OUTPUT_NAME=/tmp/browser-qa$n.json node_modules/.bin/playwright test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile --workers=2 --reporter=list,json
    done
    python3 docs/evidence/P09-QA-AUTO-002/report.py /tmp/browser-qa1.json /tmp/browser-qa2.json

این دو اجرا محلی بودند. در کنار آن‌ها، [تست برنامهٔ واقعی](../P08-QA-AUTO-015F/summary.md) جداگانه با پاسخ مصنوعی HTTP انجام شد. ابزار gh در این نشست نصب نیست و دو گزارش اجرای میزبانی‌شده در دسترس نبود. معیار گزارش Actions و روند آن باز است.

## بازآزمایی ۲۰۲۷/۰۱/۰۱

در macOS، مبنای 84feaadd، اجرای آفلاین Gradle با تنظیم محلی Android SDK و دو worker برای :composeApp:compileKotlinJvm و :composeApp:compileKotlinJs و :composeApp:generatePwaFiles موفق شد. هر دو اجرای Chrome طبق فرمان بالا با نام گزارش‌های b1.json و b2.json به‌ترتیب در ۲۷٫۱ و ۲۸٫۸ ثانیه تمام شدند. [خروجی خلاصه‌ساز و دو آزمون اعلان](2027-01-01.txt) حاصل اجرای واقعی report.py و node --test tests/e2e/notification-worker.check.cjs است. چهار سناریوی وابسته به staging در هر دور کنار گذاشته شدند. هیچ retry یا شکست دیده نشد. هیچ‌کدام از این اجراها گزارش میزبانی‌شدهٔ CI یا آزمون درگاه واقعی نیست. وضعیت BLOCKED تا دریافت دو گزارش هم‌شاخهٔ Actions و تطبیق با گیت‌های وردپرس و PR حفظ شد.
