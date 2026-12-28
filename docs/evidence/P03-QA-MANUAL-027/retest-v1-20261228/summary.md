<div dir="rtl" align="right">

# بازآزمایی P03-QA-MANUAL-027 پس از اصلاح Manifest v1

- تاریخ و آزمون‌گر: ۲۸ دسامبر ۲۰۲۶، Codex با Chrome ‏`153.0.8010.36` و Playwright.
- مبنای سرور: `1d98c3f8`، شامل اصلاح سازگاری Manifest وردپرس با ۱۲ شناسهٔ v1 در `P04-WORDPRESS-CODE-051`.
- کلاینت: همان بیلد توسعهٔ WordPress PWA که در اجرای ناموفق قبلی استفاده شد. فایل `composeApp.js` برابر ۵۸٬۵۵۴٬۸۷۴ بایت با SHA-256 ‏`b74031397a71eafffca645ea4dd4574376980b526caa5db10d1edce325436068` بود. بایت‌های دریافت‌شده از Apache با فایل بیلد تطبیق داده شدند. [گزارش اجرای قبلی](../live-client-qa-20261228.md)
- محیط: Windows، Chrome Desktop با viewport ‏`1100×820`، WordPress ‏`6.4.3`، PHP ‏`8.1.27`، WooCommerce ‏`8.9.3`، MariaDB ‏`10.6` و دادهٔ مصنوعی. سه حالت Theme-only، Plugin-only با Twenty Twenty-Four و co-install در محیط ایزوله روی HTTP محلی اجرا شدند. Service Worker خود بیلد فعال بود.
- صف: چهار پیش‌نیاز `026`، `011B`، `025A` و `018` همچنان `DONE` بودند. کارت پس از اصلاح مانع از `BLOCKED` به `READY` رفت.

## نتیجه

`DONE`. اجرای نهایی ساعت ۱۴:۵۲ به وقت محلی با exit ‏`0` پایان یافت. **۳۳ از ۳۳** بررسی پاس شد و هیچ خطای JavaScript در صفحه ثبت نشد. [ماتریس نهایی و درخواست‌های HTTP](browser-matrix.json)

| سناریو | Theme-only | Plugin-only | Co-install |
| --- | --- | --- | --- |
| ذخیرهٔ پنل و دریافت Manifest | ۱۲ شناسهٔ v1؛ روشن و خاموش، هر دو `200` با ETag متفاوت | همان | همان |
| روشن شدن فروشگاه | منوی ۴ گزینه؛ محصول از دیپ‌لینک با API ‏`200` باز شد | همان | همان |
| خاموش شدن فروشگاه | منوی ۳ گزینه؛ API مستقیم `403 FEATURE_DISABLED`؛ refresh دیپ‌لینک ۰ درخواست محصول | همان | همان |
| بستن کامل Chrome و بازکردن لینک خاموش | guard کلاینت نمایش داده شد؛ ۰ درخواست محصول | همان | همان |
| قطع فقط Manifest و تلاش دوباره | پیام حالت امن؛ پس از وصل، `304` و بازگشت منوی ۳ گزینه | همان | همان |
| قطع کامل و بازگشت شبکه | ۱۸ درخواست در پراکسی قطع شد؛ ۰ درخواست به WordPress رسید. پس از وصل، دیپ‌لینک با ۰ درخواست محصول مسدود ماند | همان | همان |

در قطع **فقط Manifest**، سند تازه از تنظیمات محلی شروع کرد و چهار درخواست فروشگاهی به سرور رسید که همگی `403` گرفتند. پس از تلاش دوباره، پیام حالت امن ناپدید شد و Manifest مؤثرِ خاموش دوباره اعمال شد. [پنل پس از خاموشی](co-install-admin-off.png) · [منوی روشن](co-install-enabled-home.png) · [لینک پس از restart](co-install-restart-disabled.png) · [قطع Manifest](co-install-manifest-disconnected.png) · [قطع کامل](co-install-offline.png)

اجرای نخست ۳۰/۳۳ پاس شد. سه timeout مربوط به یافتن منوی روشن در زمان راه‌اندازی Service Worker بودند. تلاش میانی با `waitForFunction` خودِ ابزار آزمون، خطای CSP ایجاد کرد. در اجرای نهایی، آزمون با `expect.poll` و خواندن وضعیت کنترل Service Worker منتظر آماده‌شدن مرورگر ماند. CSP، کد برنامه و SHA-256 بیلد ثابت ماندند. [ماتریس اجرای نخست](initial-browser-matrix.json)

## مراحل آزمون

در هر میزبان، `commerce.core` از مسیر `wp-admin → Carmilla → تنظیمات و قابلیت‌ها` روشن شد. لینک `/pwa/#/product/qa-manifest-product` به محصول مصنوعی وصل شد. پس از خاموش‌کردن از همان پنل، بیلد بدون بازسازی refresh شد. برای راه‌اندازی مجدد، فرایند Chrome کاملاً بسته و همان پروفایل دوباره باز شد.

در سناریوی قطع Manifest، پراکسی آزمایشی فقط اتصال HTTP ‏`/wp-json/carmilla/v1/client-manifest` را قطع کرد. سپس مسیر وصل شد و دکمهٔ «تلاش دوباره» از UI کلیک شد. برای قطع کامل، Chrome به حالت Offline رفت و پراکسی همهٔ درخواست‌های محیط را قطع کرد تا Service Worker هم به WordPress نرسد. پس از وصل شبکه، دیپ‌لینک همان محصول دوباره بررسی شد.

## بازتولید

از ریشهٔ مخزن `D:/Android/AndroidStudioProjects/kmp-shop` با Docker، Chrome و وابستگی‌های نصب‌شدهٔ `package.json` اجرا کنید. آماده‌سازی بیلد PWA و ZIP ووکامرس در [گزارش قبلی](../live-client-qa-20261228.md#بازتولید) آمده است.

```powershell
./gradlew.bat --offline --console=plain --max-workers=2 :composeApp:jvmTest --tests 'com.kazemieh.shop.ManifestIntegrationWiringTest'
node --check docs/evidence/P03-QA-MANUAL-027/verify-live-staging.cjs
node docs/evidence/P03-QA-MANUAL-027/verify-live-staging.cjs `
  .artifacts/P03-MANIFEST-CODE-011/fresh-pwa `
  .artifacts/P03-QA-MANUAL-027/woocommerce.8.9.3.zip `
  .artifacts/P03-QA-MANUAL-027/retest-after-v1/browser-stabilized
```

آزمون هدفمند JVM پنج سناریو را با exit ‏`0` و بدون شکست یا skip تأیید کرد. [خروجی و خلاصهٔ XML](jvm-wiring.log)

این شواهد برای سناریوی PWA کارت ۰۲۷ هستند. محیط Production، کلاینت native Android و Spring در این بازآزمایی اجرا نشدند. آزمون محصول، اطلاعات مشتری و پرداخت واقعی ندارد.

</div>
