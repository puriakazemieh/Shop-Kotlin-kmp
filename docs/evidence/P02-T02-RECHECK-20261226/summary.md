<div dir="rtl" align="right">

# اجرای دوبارهٔ P02-T02 — ۲۶ دسامبر ۲۰۲۶

مبنا کامیت `f0cb5975` با اصلاح محلی در [کلاس تست قرارداد وردپرس](../../../core/config/capabilities/src/jvmTest/kotlin/com/kazemieh/config/capabilities/WordPressCanonicalContractTest.kt) است. آخرین `assertIs` نوع بازگشتی متد را تعیین می‌کرد و JUnit کلاس را با خطای `should be void` رد می‌کرد. `runBlocking<Unit>` نوع مورد انتظار JUnit را صریح کرد. هر سه تست کلاس اجرا و پاس شدند.

| مجموعه | اجرا | پاس | شکست، خطا یا ردشده |
| --- | ---: | ---: | ---: |
| KMP روی JVM | ۱۵۲ | ۱۵۲ | ۰ |
| اندروید، ۱۲ گونهٔ ساخت با ۵ تست در هر گونه | ۶۰ | ۶۰ | ۰ |
| مرورگری JS در Chrome Headless، ماژول‌های data و network | ۱۶ | ۱۶ | ۰ |
| WordPress hermetic، ۱۴ اسکریپت در هر یک از PHP 7.4 / 8.1 / 8.2 | ۴۲ | ۴۲ | ۰ |

[شمارش هر وظیفهٔ Gradle و نتیجهٔ هر اسکریپت PHP](verified-results.json)

## بازتولید

فرمان‌ها از ریشهٔ مخزن، روی Windows و Gradle 8.14.3 اجرا شدند.

- آزمون‌های JVM و اندروید با کد خروج ۰ اجرا شدند.

```powershell
.\gradlew.bat --offline --continue --console=plain --no-build-cache test :core:config:capabilities:jvmTest --rerun :composeApp:jvmTest --rerun :core:common:jvmTest --rerun :core:data:jvmTest --rerun :core:domain:jvmTest --rerun :core:navigation:jvmTest --rerun :core:network:jvmTest --rerun :androidApp:testCarmilaDebugUnitTest --rerun
```

- نخستین اجرای دو `jsBrowserTest` پیش از اجرای تست‌ها با کد ۱ و خطای نبود `skiko.mjs` در خروجی تولیدی متوقف شد. پس از تکمیل compile-sync، دو فایل `skiko.mjs` و `skiko.wasm` از آرشیو محلی `org.jetbrains.skiko:skiko-js-wasm-runtime:0.9.37.3` با SHA-256 منطبق با متادیتای Gradle در پوشهٔ تولیدی `kotlin` هر بستهٔ تست قرار گرفتند. اجرای مجدد با استفاده از خروجی موجود compile-sync با کد ۰ تمام شد. این آماده‌سازی محلی برای اجرای مرورگری لازم بود. [سابقهٔ مشکل بسته‌بندی ابزار تست](../P00-PWA-AUTH-CODE-020/verification.md)

```powershell
$env:CHROME_BIN = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
.\gradlew.bat --offline --continue --console=plain --no-build-cache :core:data:jsBrowserTest --rerun :core:network:jsBrowserTest --rerun -x :core:data:jsTestTestDevelopmentExecutableCompileSync -x :core:network:jsTestTestDevelopmentExecutableCompileSync
```

- ماتریس WordPress با [گردانندهٔ قبلی P02-T02](../P02-MANUAL-GUIDE-CLOSURE-20261221/run_wp_hermetic_matrix.cjs)، همان ۱۴ اسکریپت و همان سه تصویر Docker، با شبکهٔ کانتینر غیرفعال، mount فقط‌خواندنی و مسیر گزارش مستقل اجرا شد. هر ۴۲ اجرا کد خروج صفر داشتند.

نتیجهٔ جاری جایگزین وضعیت باز این بند در [ممیزی قبلی](../P02-P03-STATUS-AUDIT-20261226/summary.md) شد.

</div>
