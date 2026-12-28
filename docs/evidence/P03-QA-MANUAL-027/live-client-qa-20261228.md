<div dir="rtl" align="right">

# P03-QA-MANUAL-027 — آزمون کلاینت و WordPress زنده روی یک بیلد

- تاریخ اجرا: ۲۸ دسامبر ۲۰۲۶، پایان اجرای نهایی ساعت ۱۳:۳۹ به وقت محلی. آزمون‌گر: Codex با Chrome ‏`153.0.8010.36` و Playwright.
- مبنای سورس: `141a8049` همراه تغییرهای موجود workspace برای ETag و اعتبارسنج زمان و نسخهٔ Manifest. چهار پیش‌نیاز `026`، `011B`، `025A` و `018` در صف `DONE` بودند. وضعیت کارت پیش از اجرای آزمون به `READY` تغییر کرد.
- محیط: Windows، کانتینرهای یک‌بارمصرف WordPress `6.4.3` با PHP `8.1.27`/Apache و MariaDB `10.6`، WooCommerce `8.9.3`، محصول و مجوز مصنوعی و حساب مدیریتی اختصاصی این اجرا. در Plugin-only قالب ثالث `twentytwentyfour` فعال بود.
- بیلد: خروجی تازهٔ توسعهٔ PWA کارت `011` با SKU ‏`carmila` و tenant ‏`local-default`. برای هر سه حالت همان فایل‌ها روی Apache سرو شدند. فایل JS دریافتی از Apache با SHA-256 فایل بیلد مقایسه شد. در جریان toggle هم بیلد ثابت ماند. [اثرانگشت بیلد](live-client-matrix-20261228.json)
- مبنای خودکار: گزارش XML همان workspace برای `ManifestIntegrationWiringTest` ‏۵/۵ و کل suiteهای JVM مربوط ‏۸۷/۸۷ پاس را ثبت کرد. نتیجهٔ UI و REST روی WordPress زنده در ماتریس این کارت ثبت شده است. [HTTP و PHP ثبت‌شدهٔ پیشین](summary-20261227.md)

## نتیجه و مانع پذیرش

`BLOCKED`. اجرای ماتریس با exit code ‏`1` پایان یافت. شمارش خودکار ۱۳ پاس و ۲۰ شکست در ۳۳ بررسی است. یک پاس خودکار در لینک روشن Plugin-only با تصویر همان اجرا ناسازگار است، چون نام محصول و پیام حالت امن هم‌زمان دیده می‌شوند. پس از بررسی تصویر، ۱۲ پاس قابل تأیید و ۲۱ مورد فاقد پذیرش هستند. [رویدادها، وضعیت‌های HTTP و شناسه‌های پاسخ](live-client-matrix-20261228.json) · [تصویر اختلاف Plugin-only](plugin-enabled-deep-link.png)

| سناریو | Theme-only | Plugin-only | Co-install |
| --- | --- | --- | --- |
| روشن و خاموش کردن `commerce.core` از پنل | ذخیره شد | ذخیره شد | ذخیره شد |
| Manifest واقعی، تغییر ETag و API محصول | `200` در روشن، `403 FEATURE_DISABLED` در خاموش | همان نتیجه | همان نتیجه |
| هم‌خوانی منوی PWA با Manifest | هنگام خاموشی ۴ گزینه به‌جای ۳ | ۴ به‌جای ۳ | ۴ به‌جای ۳ |
| refresh لینک محصول پس از خاموشی | درخواست محصول از کلاینت به API رسید و `403` گرفت | `403` | `403` |
| بستن Chrome، اجرای مجدد و بازکردن لینک خاموش | guard کلاینت عمل نکرد؛ API یک درخواست دریافت کرد و `403` داد | همان نتیجه | همان نتیجه |
| قطع اتصال Manifest، وصل مجدد و کلیک «تلاش دوباره» | حالت امن نمایش داده شد و revalidation پس از اتصال رسید؛ کلاینت در حالت محلی ماند | همان نتیجه | همان نتیجه |
| قطع تمام ترافیک آزمون و بازیابی | حالت امن نمایش داده شد و درخواست‌های قطع‌شده به WordPress نرسیدند. پس از اتصال، مسیر خاموش دوباره درخواست محصول فرستاد و `403` گرفت | همان نتیجه | همان نتیجه |

هر شش پاسخ ثبت‌شدهٔ Manifest در حالت روشن و خاموش، در هر سه میزبان `schemaVersion=1` و tenant صحیح داشتند. از ۵۱ شناسهٔ منتشرشده، ۴۰ شناسه در کاتالوگ v1 کلاینت تعریف نشده‌اند، از جمله `theme.base`، `commerce.cart` و alias ‏`shop`. WordPress خروجی resolver شامل aliasها را در پاسخ عمومی می‌گذارد و کلاینت با مشاهدهٔ هر شناسهٔ ناشناخته کل Manifest را رد می‌کند. بنابراین مقدار `commerce.core=false` در PWA اعمال نشد. API داده را نداد و بازشدن مسیر و ارسال درخواست همچنان شکست پذیرش کلاینت است. [ساخت پاسخ WordPress](../../../wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php#L242) · [افزودن aliasها](../../../wordpress/packages/carmilla-core/inc/Catalog/CapabilityResolver.php#L340) · [اعتبارسنج v1](../../../core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/FeatureCatalog.kt#L30)

در حالت روشن، API محصول مصنوعی `200` داد و محتوا نمایش داده شد. پیام حالت امن همراه محتوای محصول در تصاویر دیده می‌شود. در Plugin-only ثبت دو تصویر در اجرای اول timeout شد و اجرای نهایی تصویر لینک روشن را ذخیره کرد. در اجرای اول، Offline کردن Chrome همچنان یک revalidation از Service Worker در هر حالت به WordPress رساند. در اجرای نهایی پراکسی این درخواست را همراه سایر ترافیک قطع کرد و در هیچ حالت درخواست Manifest یا کاتالوگ از آن عبور نکرد. [محصول و حالت امن](theme-enabled-deep-link.png) · [پنل پس از خاموشی](co-install-admin-off.png) · [قطع Manifest](theme-manifest-disconnected.png) · [قطع کامل](theme-offline.png) · [لینک پس از restart](theme-restart-disabled.png)

شرط رفع مانع، هم‌خوانی پاسخ v1 وردپرس با کلاینت و پاس‌شدن دوبارهٔ همین ماتریس است. پس از خاموشی از پنل، منوی فروشگاه باید تغییر کند و لینک محصول با refresh، بعد از بازگشت شبکه و بعد از restart باید پیش از ارسال درخواست محصول مسدود شود.

## روش اجرا

مراحل در سه حالت Theme-only، Plugin-only و co-install روی همان بیلد اجرا شدند. فرم `wp-admin → Carmilla → تنظیمات و قابلیت‌ها` با کلیک و nonce عادی ذخیره شد. محصول مصنوعی روی مسیر PWA ‏`/pwa/#/product/qa-manifest-product` و مسیر REST ‏`/wp-json/carmilla/v1/api/products/qa-manifest-product` قرار داشت. برای restart، Chrome کاملاً بسته و با همان پروفایل آزمایشی مجدداً باز شد. برای قطع Manifest، پراکسی loopback اتصال همان endpoint را قطع کرد و سایر درخواست‌ها به Apache و WordPress رسیدند. برای قطع کامل، هم Chrome به حالت Offline رفت و هم پراکسی تمام اتصال‌های محیط آزمون را قطع کرد. Service Worker واقعی بیلد در تمام مراحل فعال ماند.

## بازتولید

از ریشهٔ مخزن با Docker، Chrome، Node و وابستگی‌های نصب‌شدهٔ `package.json` اجرا کنید. برای بازتولید همین بیلد به سورس و تغییرهای workspace ثبت‌شده در بخش محیط نیاز است.

```powershell
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain '-Pkotlin.compiler.execution.strategy=in-process' :composeApp:jsBrowserDevelopmentWebpack
$bundle = '.artifacts/P03-MANIFEST-CODE-011/fresh-pwa'
New-Item -ItemType Directory -Force -Path $bundle | Out-Null
Copy-Item -Path 'composeApp/build/processedResources/js/main/*' -Destination $bundle -Recurse
Copy-Item -Path 'composeApp/build/kotlin-webpack/js/developmentExecutable/*' -Destination $bundle
$qaRoot = '.artifacts/P03-QA-MANUAL-027'
New-Item -ItemType Directory -Force -Path $qaRoot | Out-Null
curl.exe -fSL 'https://downloads.wordpress.org/plugin/woocommerce.8.9.3.zip' -o "$qaRoot/woocommerce.8.9.3.zip"
node --check docs/evidence/P03-QA-MANUAL-027/verify-live-staging.cjs
node docs/evidence/P03-QA-MANUAL-027/verify-live-staging.cjs
```

Checksum بسته WooCommerce برابر `d95cd3f308f3428883c9040c310ecb983c50e93c6298f4225fe400849ddc80ac` است. ابزار گزارش، تصاویر و پروفایل آزمایشی را در `.artifacts/P03-QA-MANUAL-027/` می‌گذارد. دو تلاش راه‌اندازی نخست به نصب بسته WooCommerce و فایل سرو‌شدهٔ Apache نرسیدند. در اجرای ماتریس، نصب از ZIP داخل کانتینر و کپی مستقیم خروجی بیلد به مسیر Apache انجام شدند.

محیط staging محلی و ایزوله با WordPress واقعی بود. سناریوی Spring، دستگاه Android، نسخهٔ منتشرشده و دادهٔ مشتری در این اجرا به کار نرفتند.

</div>
