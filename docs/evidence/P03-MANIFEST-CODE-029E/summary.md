<div dir="rtl" align="right">

# اعتبارسنجی امضای Manifest در Web/PWA

۲۸ دسامبر ۲۰۲۶ · شاخهٔ `feature` · مبنا `0a100a65`. پیش‌نیاز مستقیم `029C` در صف `DONE` بود. [قرارداد امضا](../../contracts/FEATURE_MANIFEST_SIGNING_V1_FA.md) · [شواهد bootstrap و کش مشترک](../P03-MANIFEST-CODE-029C/summary.md)

ورودی JS پیش از bootstrap، verifier مرورگر و مجموعهٔ pinهای عمومی بیلد را به Koin می‌دهد. verifier از `SubtleCrypto.importKey` و `SubtleCrypto.verify` برای Ed25519 خام استفاده می‌کند. با نبود API یا رد Promise، bootstrap به حالت امن می‌رود. پیکربندی اختیاری `carmillaManifestTrustFile` همان ورودی قابل اعتماد Android و Desktop است و از زمان ساخت وارد کد می‌شود. [Web Crypto importKey](https://developer.mozilla.org/en-US/docs/Web/API/SubtleCrypto/importKey) · [Web Crypto verify](https://developer.mozilla.org/en-US/docs/Web/API/SubtleCrypto/verify)

درخواست Manifest در حالت امضای اجباری با `cache: no-store` به Fetch می‌رسد. Service Worker هر دو پروفایل از مدیریت درخواست Manifest صرف‌نظر می‌کند. فقط bootstrap می‌تواند `If-None-Match` را از رکورد تأییدشده بفرستد و `304` منطبق را برگرداند. پس از reload، رکورد حافظه از نو شروع می‌شود. [حالت cache در Fetch](https://developer.mozilla.org/en-US/docs/Web/API/Request/cache) · [HTTP 304](https://www.rfc-editor.org/rfc/rfc9110.html#name-304-not-modified)

## بازتولید

فرمان‌ها از ریشهٔ مخزن روی Windows و JDK 17 اجرا می‌شوند. اسکریپت fixture از نمونهٔ مشترک `029A` استفاده می‌کند و برای اجرای محلی یک جفت‌کلید موقت می‌سازد. فایل‌های موقت فقط pin عمومی و پاسخ‌های آمادهٔ HTTP را نگه می‌دارند. مرورگر همان خروجی Gradle را از origin حلقهٔ محلی `http://127.0.0.1:18741` بار می‌کند. در سناریوهای Web ثبت Service Worker بسته است و در سناریوهای PWA کنترل worker از داخل صفحه تأیید می‌شود.

```powershell
$task = 'docs/evidence/P03-MANIFEST-CODE-029E'
$work = '.artifacts/P03-MANIFEST-CODE-029E'
node "$task/verify-browser.cjs" --prepare $work
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain `
  '-Pkotlin.compiler.execution.strategy=in-process' `
  "-PcarmillaManifestTrustFile=$work/trust.json" `
  --init-script "$task/browser-fixture.init.gradle" :composeApp:jsBrowserDevelopmentWebpack
$bundle = New-Item -ItemType Directory -Path "$work/pwa-bundle" -Force
Copy-Item -Path 'composeApp/build/processedResources/js/main/*' -Destination $bundle.FullName -Recurse -Force
Copy-Item -Path 'composeApp/build/kotlin-webpack/js/developmentExecutable/*' -Destination $bundle.FullName -Force
node "$task/verify-browser.cjs" --verify $work $bundle.FullName chrome msedge
```

init script فقط در بیلد آزمون یک تابع QA اضافه می‌کند تا bootstrap واقعی در همان document دوباره درخواست بفرستد. تابع QA از verifier، transport و سیاست کش موجود استفاده می‌کند. وضعیت UI روی ناوبری عادی و هنگام reload از صفحهٔ واقعی خوانده می‌شود. [اجرای ماتریس](verify-browser.cjs) · [ورودی اختصاصی QA](browser-fixture/ManifestBrowserFixture.kt)

## نتیجهٔ اجرای بیلد

هر ۱۳ سناریو در Chrome `153.0.8010.36` و هر ۱۳ سناریو در Edge `159.0.4402.78` پاس شد. هر دو مرورگر همان خروجی webpack را دریافت کردند. SHA-256 فایل `composeApp.js` برابر `f42fbc77f83b62e8d092121907c2688c2ad6a33b4025cc4d8d5c674e7900229b` بود. سرویس محلی ۳۱ درخواست Manifest با پاسخ‌های `200`، `304` و `503` ثبت کرد. [خروجی ماشینی، نسخه‌ها و اثر انگشت فایل‌ها](browser-results.json)

| سناریو | نتیجه در هر دو مرورگر |
|---|---|
| Web با امضای معتبر و secure context | رابط عادی با چهار گزینهٔ ناوبری بار شد. [نمونهٔ UI](chrome-web-valid.png) |
| Web با پاسخ فاقد امضا، پاسخ دست‌کاری‌شده یا `SubtleCrypto` شبیه‌سازی‌شدهٔ در دسترس‌نبودنی | حالت امن با سه گزینهٔ ناوبری فعال شد. |
| PWA پس از کنترل صفحه توسط Service Worker نسخهٔ `15` | همان پاسخ امضاشده از شبکه تأیید شد. هیچ رکورد Manifest در `CacheStorage` ایجاد نشد. |
| `304` منطبق با ETag در همان document | bootstrap منبع `LAST_KNOWN_GOOD` را ثبت کرد و رابط عادی برقرار ماند. [نمونهٔ UI](chrome-pwa-304.png) |
| `503` موقت در همان document | bootstrap از رکورد تأییدشدهٔ جاری استفاده کرد. |
| `304` با ETag متفاوت | bootstrap به `LOCAL` رفت و درخواست بعدی بدون ETag قدیمی با پاسخ تازهٔ `200` انجام شد. |
| `304` پس از انقضای رکورد در همان document یا پس از reload | bootstrap رکوردی برای استفاده نداشت و به حالت امن رفت. برای سناریوی انقضا فقط ساعت همان صفحه در Playwright جلو برده شد. [کنترل ساعت آزمون](https://playwright.dev/docs/clock) |
| پاسخ بی‌امضا با وجود رکورد قبلی تزریق‌شده در `CacheStorage` | درخواست واقعی HTTP رسید و پاسخ رد شد. پس از reload نیز حالت امن فعال شد. [نمونهٔ UI](msedge-pwa-unsigned.png) |
| `503` در document تازه، سپس reload با `200` معتبر | در خطا حالت امن فعال شد و پس از دریافت پاسخ تازه، رابط عادی برگشت. |

سرور آزمون فقط endpoint مانیفست و فایل‌های بیلد را فراهم می‌کند و درخواست‌های محتوای خانه `404` گرفته‌اند. در تصاویر، منوی سبد خرید و نوار حالت امن نشانهٔ نتیجهٔ bootstrap هستند.

هر ۶۳ آزمون JVM ماژول قابلیت‌ها نیز پاس شدند. بررسی نحوی هر دو Service Worker و اسکریپت آزمون موفق بود. اجرای مرورگری این کارت از fixture محلی WordPress استفاده کرد. ماتریس اتصال به میزبان‌های واقعی WordPress در کارت `029G` دنبال می‌شود.

کامپایل پیش‌فرض JS، بدون فایل pin و اسکریپت QA، موفق بود. بررسی این مسیر یک خطای ورودی اختیاری Gradle را آشکار کرد و مولد اصلاح شد تا در نبود فایل، binding تهی بسازد. پس از اصلاح، بیلد با pin نیز دوباره ساخته شد و اثر انگشت هر پنج فایل با بیلد آزموده‌شده یکسان بود. [خروجی build و آزمون‌ها](verification.txt)

GitNexus یک فراخوان مستقیم و یک جریان متأثر برای `remoteManifestModule` گزارش کرد. `generatePwaFiles` با ریسک `CRITICAL` گزارش شد. برای entrypoint وب و transport نتیجه `UNKNOWN` بود و فراخوانی‌ها در سورس خوانده شدند. تغییر تولید Service Worker به عبور درخواست Manifest و به‌روزرسانی نسخهٔ کش محدود شد و رفتار آن در ماتریس مرورگری بررسی شد.

</div>
