<div dir="rtl" align="right">

# پذیرش QA تغییر قابلیت بدون بازسازی کلاینت

در ۲۸ دسامبر ۲۰۲۶، Codex کارت `P03-QA-MANUAL-020` را پس از بررسی دو پیش‌نیاز `P03-QA-AUTO-019` و `P03-QA-MANUAL-027` از `TODO` به `READY` برد. نتیجهٔ نهایی `DONE` است. مبنای بازبینی `8c575e30` و محل اجرا ریشهٔ مخزن `D:/Android/AndroidStudioProjects/kmp-shop` بود.

## پوشش پذیرش

| معیار | نتیجه و روش تأیید |
| --- | --- |
| تغییر واقعی قابلیت بدون rebuild | ماتریس زندهٔ جایگزین کارت `027` در حالت Theme-only، Plugin-only و co-install هر کدام ۱۱/۱۱ بررسی پاس شد. ذخیرهٔ پنل وردپرس Manifest را با ETag تازه منتشر کرد. روی همان PWA، منو از ۴ گزینه به ۳ رسید و API مستقیم محصول از `200` به `403 FEATURE_DISABLED` تغییر کرد. |
| دیپ‌لینک و restart | در هر سه میزبان، لینک محصول در حالت روشن باز شد. پس از خاموشی، refresh و بستن کامل Chrome و بازکردن همان پروفایل، guard نمایش داده شد و درخواست محصول صفر بود. قطع کامل و وصل شبکه و بازگشت از خطای Manifest نیز در همان ماتریس تأیید شدند. |
| Manifest نامعتبر و منقضی | در دو اجرای تازهٔ Chrome روی همان بیلد، fixture محلی یک بار schema نامعتبر و یک بار پاسخ `200` با schema v1 و انقضای ۳۰ ثانیه قبل داد. هر دو بار پیام حالت امن و ۴ گزینهٔ محلی نمایش داده شد. پس از کلیک روی «تلاش دوباره» و دریافت Manifest معتبر، پیام محو شد، منو به ۳ گزینه رسید و درخواست تازهٔ کاتالوگ صفر بود. |
| کش منقضی و اعتبارسنجی کلاینت | آزمون‌های JVM استفاده از کش معتبر روی `304` و خطای شبکه، بازگشت به تنظیمات محلی پس از انقضای کش و رد Manifest منقضی با ساعت سیستم و حداقل نسخهٔ بالاتر را تأیید کردند. |

[گزارش اجرای زندهٔ ۰۲۷](../P03-QA-MANUAL-027/retest-v1-20261228/summary.md) · [ماتریس ۳۳/۳۳ و رویدادهای شبکه](../P03-QA-MANUAL-027/retest-v1-20261228/browser-matrix.json) · [پاسخ منقضی](expired-browser.json) · [schema نامعتبر](invalid-browser.json) · [خروجی JVM](jvm-verification.txt)

![پیام حالت امن پس از پاسخ منقضی](expired-fallback.png)

![بازگشت به Manifest معتبر پس از تلاش دوباره](valid-recovery.png)

## محیط و بازتولید

ماتریس زنده از اجرای ثبت‌شدهٔ `027` استفاده می‌کند. آن اجرا با WordPress ‏`6.4.3`، PHP ‏`8.1.27`، WooCommerce ‏`8.9.3`، MariaDB ‏`10.6`، دادهٔ مصنوعی و Service Worker فعال انجام شد. آزمون تکمیلی این کارت با Chrome ‏`153.0.8010.36` در Windows و اندازهٔ `1100×820` انجام شد. برای دو پاسخ منفی از HTTP loopback و دادهٔ مصنوعی با Service Worker غیرفعال استفاده شد تا پاسخ Manifest مستقیم به کلاینت برسد.

اثر انگشت `composeApp.js` در سه اجرای مرورگری یکسان بود. SHA-256 فایل ۵۸٬۵۵۴٬۸۷۴ بایتی `b74031397a71eafffca645ea4dd4574376980b526caa5db10d1edce325436068` است.

```powershell
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain `
  '-Pkotlin.compiler.execution.strategy=in-process' :composeApp:compileKotlinJvm `
  :composeApp:jvmTest --tests '*ManifestIntegrationWiringTest' `
  --tests '*ManifestBootstrapPrecedenceTest' --tests '*ManifestRuntimeValidationTest'
$pwa = '.artifacts/P03-MANIFEST-CODE-011/fresh-pwa'
$qa = '.artifacts/P03-QA-MANUAL-020'
node --check docs/evidence/P03-QA-MANUAL-020/verify-expired-pwa.cjs
node docs/evidence/P03-QA-MANUAL-020/verify-expired-pwa.cjs $pwa "$qa/expired-browser"
node docs/evidence/P03-MANIFEST-CODE-011/verify-bootstrap-browser.cjs $pwa "$qa/invalid-browser"
```

Gradle و هر دو اجرای Chrome با exit ‏`0` پایان یافتند. از ۸ آزمون JVM، ۵ آزمون wiring، ۱ آزمون ترتیب bootstrap و ۲ آزمون clock/version بودند. هر دو اجرای مرورگر بدون خطای صفحه ثبت شدند. [نحوهٔ آماده‌سازی بیلد PWA](../P03-MANIFEST-CODE-011/bootstrap-precedence-20261228.md#بازتولید)

پذیرش این کارت در محیط QA فنی WordPress/PWA و JVM انجام شد. بازآزمایی مرورگر از پروفایل Chrome مجزا استفاده کرد. این نوبت شامل اجرای Production یا بازآزمایی کلاینت native نبود. برای برگشت کافی است تغییر مستندات و فایل‌های شواهد همین کارت بازگردانده شود.

</div>
