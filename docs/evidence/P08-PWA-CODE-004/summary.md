# Evidence for P08-PWA-CODE-004

## Baseline
- git status: Clean before changes.

## Changes
- Modified composeApp/build.gradle.kts task generatePwaFiles.
- Added required fields to Web Application Manifests (id, scope, start_url, icons).
- Created dummy icon-192.png and icon-512.png in webMain/resources to fulfill Chromium PWA installability requirements.

## Reviewer
- Reviewer: AI Agent
- Result: PASS

## بازآزمایی ۳۰ دسامبر ۲۰۲۶

در c3a8d408 هر دو فایل ۱×۱ بودند و check-icons.cjs برای ۱۹۲ شکست خورد. Chrome 159 خطای no-acceptable-icon داد. از نشان متنی رابط فارسی با رنگ #20305c و فونت typeface_fa.ttf برای هر دو میزبان استفاده شد. render-icons.cjs با CHROME_CHANNEL=chrome فایل‌ها را می‌سازد. نسل کش وردپرس و Spring جداگانه بالا رفت.

- بعد از تکمیل metadata محلی برای JVM، :composeApp:compileKotlinJvm موفق بود، ۲۶۳ تسک. :composeApp:compileKotlinJs و jsProductionExecutableCompileSync موفق بودند.
- node docs/evidence/P08-PWA-CODE-004/check-icons.cjs build/js/packages/kmp-shop-composeApp/kotlin برای چهار ترکیب اندازه و میزبان موفق بود.
- در سرور موقت 127.0.0.1 با خروجی واقعی AUDIT-WEB-DIST و جایگزینی فقط آیکون‌ها و workerهای تازه از خروجی مرحلهٔ Sync، اجرای install.cjs با پورت محلی ۱۸۷۷۳ و پروفایل جدا و پایدار برای هر میزبان هیچ خطای manifest یا installability نداد. برای تکرار روی dist در پورت ۱۸۷۷۱ اجرا کنید. این آزمون بررسی قابلیت نصب مرورگر است و نصب روی دستگاه فیزیکی را اثبات نمی‌کند.
- بازگشت با بازیابی منابع قبلی و تغییر مجدد نسخه کش ممکن است. مجوز انتشار یا تأیید تجاری نشان از این آزمایش نتیجه نمی‌شود.
