# کنترل معماری و کیفیت و بستهٔ انتشار، ۳۰ دسامبر ۲۰۲۶

مبنا fb8c8ca5، macOS، Gradle 8.14.3، Node 26.5.1. تطبیق با [گیت ثبت‌شده](../P02-CORE-GATE-018/summary-20261227.md).

- `./gradlew --offline -I "$d/local.gradle" architectureCheck --no-daemon --max-workers=2` کد صفر، ۲۲ ثانیه. برای بازیابی افزونه‌های Gradle، در مسیر موقت d کش modules-2/files-2.1 بر اساس group/artifact/version به صورت مخزن Maven محلی پیوند داده شد. در موارد چندنسخه‌ای فقط فایل منطبق با SHA-256 ثبت‌شده انتخاب شد. init script مخزن را در pluginManagement و dependencyResolutionManagement و buildscript اضافه کرد. سیاست بررسی وابستگی‌ها تغییر نکرد. در محیط با دسترسی عادی به مخازن از فرمان architectureCheck در pr-gate.yml استفاده کنید.
- `node tools/code-quality/test_plugin_check_baseline.cjs` و `node tools/code-quality/test_theme_check_baseline.cjs` هر دو کد صفر. این‌ها سناریوهای کنترل خط مبنا هستند و جای اجرای اسکن کامل روی ZIP جاری را نمی‌گیرند.
- در مسیر موقت خالی، `node tools/ci/generate_sbom.cjs --out-dir "$out" --version 1.0.0` با کد ۱ و بدون خروجی رد شد. پس از ساخت فایل آزمایشی carmilla-web-release.zip با محتوای fixture، همان فرمان با کد صفر، CycloneDX 1.5 و SPDX 2.3 تولید کرد. در مسیر خروجی `shasum -a 256 -c SHA256SUMS.txt` برابر OK بود. کنترل تولید metadata و checksum اعتبار یک ZIP قابل نصب یا عرضه را ثابت نمی‌کند.

استثناهای معماری، گیت‌های CI، نصب Android و Spring بر پایهٔ این آزمون محلی تغییر وضعیت ندارند.
