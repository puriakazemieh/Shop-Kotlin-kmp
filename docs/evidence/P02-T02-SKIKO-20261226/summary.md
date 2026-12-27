<div dir="rtl" align="right">

# رفع بسته‌بندی Skiko و اجرای P02-T02 — ۲۶ دسامبر ۲۰۲۶

مبنای اجرا `f0cb5975` با اصلاح محلی پیشین در `WordPressCanonicalContractTest` و تنظیم جدید Gradle بود. هر دو ماژول `core:data` و `core:network` در زمان اجرای تست مرورگری به‌طور غیرمستقیم Compose UI و Skiko دارند. فایل‌های وب Skiko در منابع تست آن ماژول‌ها ثبت نشده بودند.

[تنظیم مشترک Gradle](../../../build-logic/convention/src/main/kotlin/carmilla.skiko.browser-test.gradle.kts) نسخه را از Skiko انتخاب‌شده در classpath تست می‌گیرد و آرشیو runtime را از پیکربندی قفل‌شدهٔ `skikoBrowserTestRuntime` resolve می‌کند. وظیفهٔ استاندارد `jsTestProcessResources` فایل‌های `skiko.mjs` و `skiko.wasm` را به منابع تست اضافه می‌کند و Kotlin/JS آن‌ها را در بستهٔ تست قرار می‌دهد. تغییر در classpath تولیدی یا نسخهٔ وابستگی‌های موجود لازم نبود. [راهنمای اجرای تست Kotlin/JS](https://kotlinlang.org/docs/js-running-tests.html)

## اعتبارسنجی بازتولید خودکار

ابتدا فایل‌های باقی‌مانده از آماده‌سازی دستی قبلی را از دو پوشهٔ تولیدی بستهٔ تست کنار گذاشتم. اجرای کامل با پردازش منابع و compile-sync فعال با کد خروج ۰ به پایان رسید. بعد فایل‌های تولیدشدهٔ Skiko را هم از پوشهٔ منابع و هم از بستهٔ هر تست کنار گذاشتم و فقط دو وظیفهٔ عادی تست مرورگری را اجرا کردم. Gradle پردازش منابع و compile-sync را به‌عنوان پیش‌نیاز اجرا کرد، هر چهار فایل را ساخت و ۱۶ تست مرورگری پاس شدند.

```powershell
$env:CHROME_BIN = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
.\gradlew.bat --offline --console=plain --no-build-cache :core:data:jsBrowserTest --rerun :core:network:jsBrowserTest --rerun
```

## اجرای دوبارهٔ P02-T02

| مجموعه | پاس / اجرا |
| --- | ---: |
| KMP روی JVM | ۱۵۲/۱۵۲ |
| Android، ۱۲ گونهٔ ساخت | ۶۰/۶۰ |
| Kotlin/JS در Chrome Headless | ۱۶/۱۶ |
| WordPress hermetic، ۱۴ اسکریپت بر روی هر سه نسخهٔ PHP | ۴۲/۴۲ |

مجموعهٔ Gradle با وظیفهٔ ریشهٔ `test` و اجرای اجباری وظایف `jvmTest` در `composeApp`، `core:config:capabilities`، `core:common`، `core:data`، `core:domain`، `core:navigation` و `core:network` به‌همراه آزمون مرورگر اجرا شد. هر ۱۲ وظیفهٔ Android با گزینهٔ `--rerun` جداگانه اجرا شدند. Gradle با `--offline --continue --console=plain --no-build-cache` و قفل وابستگی فعال اجرا شد. ماتریس Docker شامل PHP 7.4، 8.1 و 8.2 با شبکهٔ کانتینر غیرفعال و mount فقط‌خواندنی بود.

[نتایج هر وظیفه و اسکریپت، همراه با SHA-256 فایل‌های تولیدشده](verified-results.json) · [گزارش اجرای پیشین با آماده‌سازی دستی](../P02-T02-RECHECK-20261226/summary.md)

</div>
