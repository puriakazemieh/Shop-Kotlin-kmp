<div dir="rtl" align="right">

# P03-MANIFEST-CODE-011 — ترتیب bootstrap، fallback و کش معتبر

- تاریخ: ۲۸ دسامبر ۲۰۲۶، Codex.
- مبنا: `141a8049` و تغییرهای موجود `P03-WPPLUGIN-CODE-009` و `P03-MANIFEST-CODE-011B` در workspace.
- پیش‌نیازها: `P03-WPPLUGIN-CODE-010` و `P03-MANIFEST-CODE-011A` تا `P03-MANIFEST-CODE-011E` در صف `DONE` بودند. کارت والد پس از بررسی `010` و `011B` در وضعیت `READY` قرار گرفت. کارت دیگری `READY` نبود.
- نتیجه: `DONE`. مسیر اجرایی موجود معیارهای کارت را پوشش داد. تغییرهای این نوبت شامل آزمون JVM، ابزار بازتولید مرورگری و مستندات است.

## ترتیب اجرا

۱. چهار flag محلی `contentBlog`، `commerceCore`، `commercePhysical` و `commerceDigital` از `localFeatures` در `tools/build-config/products.json` برای SKU همان برنامه تولید می‌شوند. `LocalFeatureManifestSource` آن‌ها را به سقف کامپایل محدود می‌کند و حاصل، مبنای `EffectiveFeatureStore` است.
۲. bootstrap از `Loading` شروع می‌شود. برنامه تا تکمیل درخواست Manifest و ترمیم نشست، NavHost را نمایش نمی‌دهد و نتیجه را پیش از ناوبری در استور قابلیت‌ها اعمال می‌کند.
۳. Manifest معتبر tenant می‌تواند مجموعهٔ محلی را محدود کند. در بازآزمایی شرطی، `304` از کش درون‌حافظه‌ای معتبر همان namespace استفاده می‌کند. در خطای ارتباطی نیز قابلیت‌های همان کش اعمال می‌شوند و UI وضعیت خطا را نمایش می‌دهد. طول اعتبار کش به حد پایین‌تر TTL و `expiresAt` محدود است.
۴. اگر کش معتبری موجود نباشد، از جمله هنگام انقضا یا رد پاسخ tenant دیگر در شروع سرد، تنظیمات محلی اجرا می‌شوند. در زمان انقضا، ETag رکورد قبلی هم ارسال نمی‌شود. دکمهٔ «تلاش دوباره» گذار از خطا به پاسخ معتبر را ممکن می‌کند.

## سناریوها و شواهد

- JVM با HTTP واقعی loopback، Ktor و تنظیمات تولیدشدهٔ SKU `carmila`: آزمون از `Loading` آغاز می‌شود و هر پنج گذار زیر را با ساعت کنترل‌شده بررسی می‌کند. اجرای هدفمند ۱/۱ پاس شد. [خروجی](jvm-precedence.log)
- PWA در Chrome ‏`153.0.8010.36`، روی بیلد توسعهٔ همان روز با viewport ‏`1100×820`: درخواست نشست مهمان پیش از پاسخ Manifest دیده شد و تا رسیدن آن، مسیر، منوی NavHost و ترافیک کاتالوگ صفر بود. پاسخ با schema نامعتبر به حالت محلی با چهار گزینهٔ ناوبری و پیام حالت امن رسید. کلیک واقعی روی «تلاش دوباره» Manifest معتبر را اعمال کرد. پیام جمع شد، منو به سه گزینه رسید و هیچ درخواست تازهٔ کاتالوگ یا خطای صفحه ثبت نشد. [رویدادهای آزمون](browser-bootstrap.json) · [تصویر حالت محلی](local-fallback.png) · [تصویر پس از تلاش دوباره](remote-recovery.png)
- Gradle با exit code ‏`0` تمام شد. گزارش‌های XML شامل ۶۲/۶۲ آزمون capabilities و ۲۵/۲۵ آزمون Compose بودند. کامپایل JVM و JS و بسته‌بندی تازهٔ JS تأیید شدند. هشدارهای source map و ماژول‌های `os` و `path` در خروجی ثبت شدند. [گزیدهٔ Gradle، شمارش XML و SHA-256 بیلد مرورگر](verification.log)
- بازبینی GitNexus و سورس: مسیرهای `FeatureManifestBootstrapCoordinator`، `App`، `AppNavHost` و `EffectiveFeatureStore` بررسی شدند. FTS و بخشی از گسترش context در CLI دچار timeout شدند. ترتیب اجرا و فراخوان‌های مبهم در سورس و با آزمون بررسی شدند.

| درخواست | پاسخ fixture | `If-None-Match` | وضعیت و منبع مورد تأیید |
| --- | --- | --- | --- |
| ۱ | `200` و tenant بیگانه | غایب | `Error / LOCAL`، فروشگاه محلی فعال |
| ۲ | `200` و Manifest معتبر همان tenant | غایب | `Ready / REMOTE`، فروشگاه و فروش دیجیتال غیرفعال |
| ۳ | `304` و کش معتبر | ETag ثبت‌شده | `Ready / LAST_KNOWN_GOOD`، همان قابلیت‌های راه‌دور |
| ۴ | `503` پیش از انقضا | ETag ثبت‌شده | `Error / LAST_KNOWN_GOOD`، همان قابلیت‌های راه‌دور |
| ۵ | `503` در لحظهٔ انقضا | غایب | `Error / LOCAL`، بازگشت به قابلیت‌های محلی |

## بازتولید

از ریشهٔ مخزن، با JDK و Node پروژه، وابستگی‌های نصب‌شدهٔ `package.json` و Chrome Desktop اجرا کنید.

```powershell
./gradlew.bat --offline --console=plain :composeApp:jvmTest --tests '*ManifestBootstrapPrecedenceTest'
$verificationArgs = @(
  '--offline', '--no-daemon', '--max-workers=2', '--console=plain',
  '-Pkotlin.compiler.execution.strategy=in-process',
  ':composeApp:compileKotlinJvm', ':core:config:capabilities:jvmTest',
  ':composeApp:jvmTest', ':composeApp:jsBrowserDevelopmentWebpack'
)
& ./gradlew.bat @verificationArgs
$freshBundle = '.artifacts/P03-MANIFEST-CODE-011/fresh-pwa'
New-Item -ItemType Directory -Force -Path $freshBundle | Out-Null
Copy-Item -Path 'composeApp/build/processedResources/js/main/*' -Destination $freshBundle -Recurse
Copy-Item -Path 'composeApp/build/kotlin-webpack/js/developmentExecutable/*' -Destination $freshBundle
node docs/evidence/P03-MANIFEST-CODE-011/verify-bootstrap-browser.cjs `
  $freshBundle .artifacts/P03-MANIFEST-CODE-011/fresh-browser
```

در اجرای اولیه، Gradle در اتصال به daemon متوقف شد و اجرای نهایی با دو worker و کامپایل در همان فرایند تکمیل شد. خروجی تازهٔ webpack زیر `kotlin-webpack` ساخته شد. مسیر `dist/js/developmentExecutable` یک خروجی قدیمی داشت و نتیجهٔ آن در پذیرش لحاظ نشد.

آزمون مرورگر روی HTTP محلی، Chrome بدون پروفایل کاربر، fixture مصنوعی WordPress و دستگاه Desktop اجرا شد. Service worker برای ایزوله‌کردن چرخهٔ Manifest در این fixture غیرفعال بود. اجرای کامل staging، تغییر پنل WordPress و restart روی artifact نصب‌شده در کارت‌های `P03-QA-MANUAL-020` و `P03-QA-MANUAL-027` پیگیری می‌شوند.

</div>
