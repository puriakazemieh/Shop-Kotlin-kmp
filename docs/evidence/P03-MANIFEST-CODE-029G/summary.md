<div dir="rtl" align="right">

# پذیرش سیاست اجباری امضای Manifest در WordPress و کلاینت‌ها

۲۸ دسامبر ۲۰۲۶ · مبنا `4a2cd2dd` در شاخهٔ `feature` · نتیجه `DONE`. پیش‌نیازهای `029B`، `029D` و `029E` در صف `DONE` بودند. به درخواست مالک، این نوبت Android و PWA را روی سه میزبان WordPress و Spring را با fixture قرارداد پوشش می‌دهد. پذیرش iOS در `029F` باز است.

## خط مبنا و اصلاح

در اجرای کامل پایه، ۴۶ از ۵۴ سناریو پاس شد. در هر سه میزبان، PWA هنگام قطع اتصال در bootstrap به رابط امن نرسید و بازآزمایی همان صفحه با کش امضاشده به خطای `Error_0` رسید. خروجی JavaScript موتور Ktor `3.3.3` نشان داد که رد شدن Fetch به `Error("Fail to fetch", cause)` تبدیل می‌شود. این خطا از transport عبور می‌کرد و مانع اجرای fallback می‌شد. در Android، اولین درخواست حالت پوسته یک کلید قبلاً فعال و همچنان مورد اعتماد را دید. بررسی کلید در آن ردیف و مقایسهٔ ETag وابسته به آن شکست خوردند. [ماتریس پایه](before-network-fix.json)

پس از اصلاح، فقط adapter مرورگر در درخواست امضای اجباری خطای شناخته‌شدهٔ اتصال Ktor را قابل بازیابی اعلام می‌کند. لغو coroutine و سایر `Error`ها مانند قبل منتشر می‌شوند. در اسکریپت آزمایش، پیش از اجرای کلاینت، HTTP واقعی وردپرس با `keyId` مورد انتظار بررسی می‌شود تا تأخیر بارگذاری مجدد پیکربندی PHP نتیجهٔ گردش را منحرف نکند.

GitNexus برای کلاس transport و رابط تنظیم درخواست، ریسک `MEDIUM`، ده ارجاع مستقیم و صفر جریان نمایه‌شده گزارش داد. برای تابع اتصال وب و متد transport نتیجهٔ قطعی نداشت. مسیر فراخوانی `main`، ثبت ماژول در Koin و ساخت transport در `remoteManifestModule` در سورس بررسی شد.

پس از تغییر transport، آزمون‌های JVM ماژول قابلیت‌ها با ۶۵ از ۶۵ و آزمون `ManifestSigningBootstrapTest` با ۵ از ۵ موفق بودند. fixture PHP هر هشت بررسی قرارداد، شامل نمونهٔ معتبر Spring، را پاس کرد. [خروجی ساخت و آزمون‌ها](verification.txt)

## نتیجهٔ بازآزمایی

| حالت WordPress | PWA در Chrome | Android API 31 |
| --- | --- | --- |
| فقط پوسته | ۱۰ از ۱۰ | ۸ از ۸ |
| فقط افزونه | ۱۰ از ۱۰ | ۸ از ۸ |
| نصب هم‌زمان | ۱۰ از ۱۰ | ۸ از ۸ |

در مجموع **۵۴ از ۵۴** سناریو پاس شد. اجرای نهایی ۹۰ تلاش واقعی روی مسیر Manifest ثبت کرد. ۳۶ مورد پاسخ `200` دریافت کردند، ۹ مورد `304` گرفتند و ۴۵ تلاش در سناریوهای قطع کنترل‌شدهٔ اتصال بسته شدند. سه `304` معتبر مستقیماً در پاسخ به درخواست شرطی PWA از WordPress دریافت شدند. شش `304` دیگر پاسخ کنترل‌شده در راه‌اندازی بدون رکورد معتبر بودند و هر دو کلاینت آن‌ها را رد کردند. [ماتریس HTTP و UI](matrix.json)

دو کلاینت امضای معتبر با کلید اولیه و کلید دومِ از پیش نصب‌شده را پذیرفتند. پاسخ فاقد امضا، دست‌کاری‌شده یا امضاشده با کلید سوم قابلیت سبد خرید را فعال نکرد. پس از قطع اتصال و راه‌اندازی تازه، حالت امن و رابط محدود نمایش داده شدند. PWA در همان صفحه با رکورد معتبر به `LAST_KNOWN_GOOD` برگشت و Service Worker رکورد Manifest در `CacheStorage` نگذاشت. پس از بازگشت اتصال و راه‌اندازی مجدد، Manifest معتبر اعمال شد. [PWA معتبر](co-install-signed-v1.png) · [PWA با پاسخ بی‌امضا](co-install-unsigned.png) · [UI معتبر Android](co-install-signed-v1.xml) · [UI امن Android](co-install-unsigned.xml)

محیط اجرای نهایی شامل WordPress `6.4.3`، PHP `8.1.27`، Sodium `1.0.18`، WooCommerce `8.9.3`، MariaDB `10.6.28`، Chrome `153.0.8010.36` و شبیه‌ساز Android 12 API 31 با بیلد `SE1A.220826.006.A1/10064458` بود. اثر انگشت APK برابر `7b0645573c2b3e41a8295a2076d122d0b736c3fc85d7c68cda8abfc6c7573be6` و اثر انگشت `composeApp.js` برابر `f5ca28be0104460c644fd56559edee183013afc400baf064a856c258d16d8cb0` است. پذیرش Desktop در [029D](../P03-MANIFEST-CODE-029D/summary.md) و پذیرش Web در [029E](../P03-MANIFEST-CODE-029E/summary.md) مستند شده‌اند. این نتیجه ورودی کارت والد `029` است و رأی گیت `022` را تغییر نمی‌دهد.

## محیط و روش بازتولید

اجرای Node از محیط یک‌بارمصرف Docker و ZIPهای واقعی WordPress استفاده می‌کند. WordPress در محیط آزمون سه کلید موقت تولید می‌کند. کلاینت‌ها دو pin عمومی مربوط به بازهٔ گردش را در بیلد می‌گیرند و کلید سوم فقط سناریوی signer نامورد اعتماد را فراهم می‌کند. پروکسی loopback پاسخ عادی Manifest را از WordPress عبور می‌دهد. پاسخ دست‌کاری‌شده، `304` بدون رکورد، و قطع اتصال به‌صورت کنترل‌شده در همین پروکسی ایجاد می‌شوند. پوشش HTTP به endpoint مانیفست محدود است.

```powershell
$qa = 'docs/evidence/P03-MANIFEST-CODE-029G'
$work = '.artifacts/P03-MANIFEST-CODE-029G'
$packages = '.artifacts/P03-MANIFEST-CODE-029B'
# بسته‌های bridge و theme در $packages و WooCommerce آزمایشی 8.9.3 در مسیر کارت 027
Remove-Item -LiteralPath "$work/build-ready" -ErrorAction SilentlyContinue
node "$qa/verify-rollout.cjs" $packages emulator-5568
```

پس از پیام آماده‌شدن `trust.json`، در ترمینال دوم اجرا کنید. این بیلد همان مسیر Gradle اپ را با ورودی عمومی مورد اعتماد اجرا می‌کند. init script وب فقط امکان بازآزمایی bootstrap را در همان صفحه فراهم می‌کند.

```powershell
$work = '.artifacts/P03-MANIFEST-CODE-029G'
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain `
  '-Pkotlin.compiler.execution.strategy=in-process' `
  "-PcarmillaManifestTrustFile=$work/trust.json" `
  '-PcarmillaApiBase=http://127.0.0.1:18751/wp-json/carmilla/v1/' `
  '-PcarmillaApplicationId=com.kazemieh.shop.qa029g' `
  --init-script docs/evidence/P03-MANIFEST-CODE-029E/browser-fixture.init.gradle `
  --init-script docs/evidence/P03-MANIFEST-CODE-029A/verify-fixture.init.gradle `
  :androidApp:assembleWordpressDebug :composeApp:jsBrowserDevelopmentWebpack `
  :core:config:capabilities:jvmTest --tests '*ManifestSigningFixtureTest'
if ($LASTEXITCODE -ne 0) { throw 'QA build failed' }
New-Item -ItemType Directory -Path "$work/pwa" -Force | Out-Null
Copy-Item 'composeApp/build/processedResources/js/main/*' "$work/pwa" -Recurse -Force
Copy-Item 'composeApp/build/kotlin-webpack/js/developmentExecutable/*' "$work/pwa" -Recurse -Force
Copy-Item 'androidApp/build/outputs/apk/wordpress/debug/androidApp-wordpress-debug.apk' "$work/carmilla.apk"
Set-Content "$work/build-ready" 'ready'
```

برای اجرای آزمون PHP روی fixture مشترک Spring و WordPress از همان فرمان ثبت‌شده در [شواهد 029A](../P03-MANIFEST-CODE-029A/summary.md) استفاده می‌شود. Spring در این پذیرش سرویس مستقلی ندارد.

</div>
