<div dir="rtl" align="right">

# ممیزی پذیرش فازهای ۰۲ و ۰۳

مبنای بازبینی ۲۶ دسامبر ۲۰۲۶، شاخهٔ `develop` کلاینت روی کامیت `f0cb5975` و کد سرور `ShopServer/Shop` روی `f0f3ed0` است. دامنه، مسیرهای مرتبط با معیارهای دو فاز در کلاینت، وردپرس، سرور و گردش‌کارهای ساخت و انتشار بود.

## فاز ۰۲ — پایهٔ مهندسی

- **ساخت، ماژول‌ها و معماری.** Version Catalog، `build-logic`، ماژول `androidApp`، گراف‌های ناوبری و کنترل وابستگی فیچرها در سورس موجودند. کامپایل `JS/JVM` و `architectureCheck` در این نوبت پاس شدند. چهار استثنای ثبت‌شدهٔ معماری در گیت `P09-QA-GATE-018` پیگیری می‌شوند. ساخت از clone تازه برای `P02-T01` روی کامیت `95fd1443` ثبت شده است. [شواهد ساخت و قفل](../P02-MANUAL-GUIDE-CLOSURE-20261221/summary.md) · [کنترل معماری](../../../architecture-check.gradle.kts)
- **تست‌ها و CI.** کنترل‌های واحد KMP/Android، ماتریس ۲۷گانهٔ WordPress/PHP/WooCommerce و PR Gate موجودند. در سورس Spring، تست context از PostgreSQL در Testcontainers استفاده می‌کند. پاس‌های قبلی Spring، ماتریس وردپرس و چرخهٔ سبز–قرمز–سبز روی PR شمارهٔ ۳۷ از شواهد ثبت‌شده خوانده شدند. در این نوبت `P02-T02` برای نسخهٔ جاری باز شد، چون یک کلاس تست capabilities به‌دلیل امضای متد JUnit مقدار بازگشتی نامعتبر دارد. این تست در کارت قرارداد وردپرس فاز ۰۴ اضافه شده است. [شواهد Spring](../P02-QA-CODE-008/EVIDENCE.md) · [شواهد PR](../P02-T05-HANDOFF-108-20261226/handoff-table.md) · [کد تست](../../../core/config/capabilities/src/jvmTest/kotlin/com/kazemieh/config/capabilities/WordPressCanonicalContractTest.kt)
- **وابستگی و انتشار.** ۳۰ lockfile تحت conventionهای KMP و متادیتای verification ثبت شده‌اند. قفل و checksum دست‌کاری‌شده در آزمون‌های تاریخی رد شده‌اند. خود ماژول `androidApp` lockfile جدا ندارد و تحت verification است. گزارش اجرای انتشار شمارهٔ `50786211491` پنج آرتیفکت واقعی، پنج checksum معتبر، دو قالب SBOM و retention ۹۰روزه را ثبت کرده است. کنترل انتشار محلی در این نوبت ۶/۶ پاس شد. [وابستگی](../P02-CI-CODE-011/summary.md) · [انتشار](../P02-CI-OPS-016/summary.md)
- **تست محصول و گیت Foundation.** نصب و ارتقای آزمایشی Android، مقایسهٔ پنج مسیر UI روی دو build و بازیابی آرتیفکت واقعی وردپرس روی کپی DB ثبت شده‌اند. تفاوت بازگشت پرداخت در صورت لغو یا شناسهٔ نامعتبر، رفع خطای نسخهٔ قدیمی در پاک‌سازی سبد را نشان می‌دهد. `PASS` گیت حداقلی فاز ۰۲ برای نسخه‌های ثبت‌شده معتبر است. [نصب Android](../P02-ARCH-CODE-013/summary.md) · [تست رابط](../P02-QA-MANUAL-017/summary.md) · [بازیابی](../P02-CORE-GATE-018/summary.md)
- **کار باز.** چهار کارت `P02-T05-FOLLOWUP-*` در صف `TODO` هستند. ۱۰۸ یافتهٔ خارج از سیاست در جدول تحویل ثبت‌اند. ۲۰ اصلاح محلی هنوز منتظر اسکن زنده‌اند. سیاست مصوب ۲۱۵ استثنا دارد. ارزیابی کنترل‌های معوق انتشار در فاز ۰۹ ادامه دارد. [جدول یافته‌ها](../P02-T05-HANDOFF-108-20261226/handoff-table.md)

## فاز ۰۳ — پروفایل ساخت و مانیفست

**پوشش تأییدشده.** مدل دو پروفایل `WORDPRESS/SPRING`، جدایی هویت و برند از BuildSpec، خروجی قطعی تنظیمات، کاتالوگ و وابستگی قابلیت‌ها، سقف کامپایل، دریافت ETag، تفکیک کلیدهای خصوصی، cache تاریخ‌دار در حافظه، بوت‌استرپ و گاردهای UI/مسیر/شبکه پیاده شده‌اند. پنج تست پایپلاین JVM و ۲۲ تست ناوبری پاس شدند. تست JVM با سرور HTTP محلی، ماژول‌های DI و دادهٔ آزمایشی اجرا می‌شود. گزارش‌های فاز ۰۴ نیز برای سه حالت واقعی وردپرس و قرارداد ETag شاهد دارند. پذیرش یکپارچهٔ کلاینت نصب‌شده در همان سه حالت باز است. Spring در این فاز fixture قرارداد است و QA سرویس واقعی در فاز ۱۵ انجام می‌شود. [پایپلاین JVM](../../../composeApp/src/jvmTest/kotlin/com/kazemieh/shop/ManifestIntegrationWiringTest.kt) · [قرارداد وردپرس](../P04-WORDPRESS-CODE-051/summary.md) · [آزمون نصب هم‌زمان](../P04-WORDPRESS-MANUAL-035/summary.md)

| کارت بازشده | دلیل و معیار پذیرش باقی‌مانده |
| --- | --- |
| `P03-SECURITY-CODE-006` | namespace هنگام ساخت نشست استفاده می‌شود. فراخوانی `switchNamespace` در سورس اجرایی تغییر tenant پیدا نشد. logout، پاک‌شدن cache خصوصی و عدم نمایش دادهٔ tenant قبلی در تغییر واقعی باید ثبت شوند. [پیاده‌سازی](../../../core/data/src/commonMain/kotlin/com/kazemieh/data/local/TokenManager.kt) |
| `P03-MANIFEST-CODE-011B` و والد `P03-MANIFEST-CODE-011` | schema/profile/tenant و ساختار JSON بررسی می‌شوند. اعتبارسنجی امضا، زمان‌های اعتبار payload و حداقل نسخهٔ app در مسیر `decode` وجود ندارد. cache با TTL محلی جای اعتبارسنجی عمر پاسخ را نمی‌گیرد. [قرارداد ADR-004](../../architecture/adr/ADR-004-FEATURE-MANIFEST-V1.md) · [پیاده‌سازی کلاینت](../../../core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/RemoteFeatureManifestClient.kt) |
| `P03-MANIFEST-CODE-025` | گارد فعلی فقط ETag مساوی با مقدار جاری را نادیده می‌گیرد. رد نسخهٔ قدیمی پس از پذیرش نسخهٔ جدید و رفتار rollback کنترل‌شده باید اثبات شوند. [استور وضعیت](../../../core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/EffectiveFeatureStore.kt) |
| `P03-MANIFEST-CODE-025A` | اتصال منو و ناوبری در کد تأیید شد. اجرای build نصب‌شده و ثبت نتیجهٔ toggle، لینک مستقیم و back stack پس از restart باقی است. وضعیت بالای کارت از قبل TODO بود و با این ممیزی ردیف صف و Master همگام شدند. [کد ناوبری](../../../core/navigation/src/commonMain/kotlin/com/kazemieh/navigation/AppNavigation.kt) |
| `P03-ANDROID-CODE-017` | تنظیم Gradle فعلی dimension به نام `brand` و شش flavor قدیمی دارد. دو پروفایل مدل مشترک و build آزمایشی، معیار dimension مستقل و دو خروجی قابل نصب را کامل نمی‌کنند. [تنظیم Android](../../../androidApp/build.gradle.kts) |
| `P03-MIGRATION-DATA-018` | انتقال غیرمخرب Theme Mod به تنظیم canonical و اجرای تکراری آن پاس شد. ارتقای شش بستهٔ Android با کلید امضای مجاز، versionCode و حفظ نشست در tenant ثابت و پاک‌سازی هنگام تغییر tenant ثبت نشده است. [شواهد مهاجرت](../P03-MIGRATION-DATA-018/summary.md) |
| `P03-QA-MANUAL-020` و `P03-QA-MANUAL-027` | اسکریپت PHP گزینه‌ها را در حافظه ذخیره می‌کند و controller را مستقیم فرا می‌خواند. تست JVM رفتار لایه‌ها را در fixture می‌سنجد. تغییر در wp-admin، مشاهدهٔ تغییر منو در build نصب‌شده، لینک مستقیم، HTTP واقعی، قطع ارتباط و restart باید در QA جایگزین با نسخه و نتیجهٔ هر گام ثبت شوند. [اسکریپت](../../../wordpress/carmilla-bridge/tests/qa-manifest-staging-scenario.php) · [شواهد تاریخی](../P03-QA-MANUAL-027/summary.md) |
| `P03-MANIFEST-GATE-022` | تصمیم تاریخی بر همین QA و مهاجرت ناقص تکیه دارد. گیت جاری `NOT_EVALUATED` است و با شواهد کافی دوباره ارزیابی می‌شود. [رکورد تاریخی](../P03-MANIFEST-GATE-022/summary.md) |

## بازتولید اجراهای محلی

محیط Windows، Gradle `8.14.3` و Docker `29.2.1`. فرمان‌های زیر از ریشهٔ مخزن کلاینت اجرا شدند. اجرای Gradle از کش محلی استفاده کرد.

- `gradlew.bat --offline --continue --console=plain architectureCheck :composeApp:compileKotlinJvm :composeApp:compileKotlinJs :core:navigation:jvmTest :core:network:jvmTest :composeApp:jvmTest --tests '*ManifestIntegrationWiringTest' --tests '*FoundationSmokeRealAdapterTest' :androidApp:testCarmilaDebugUnitTest` → خروج ۰. ناوبری ۲۲/۲۲، شبکه ۱۹/۱۹، دادهٔ آزمایشی Foundation ۸/۸، پایپلاین Manifest پنج از پنج، Android پنج از پنج. نتیجهٔ پایپلاین شاهد جاری برای `P03-QA-AUTO-026` است.
- اجرای `:core:config:capabilities:jvmTest` در فرمان اولیه → خروج ۱. از ۵۳ نتیجه، ۵۲ پاس شدند و `WordPressCanonicalContractTest` با `InvalidTestClassError` و پیام `should be void` در مرحلهٔ راه‌اندازی متوقف شد.
- `node tools/ci/verify_release_workflow.cjs` → خروج ۰، شش کنترل پاس. تولید متادیتای محلی روی فایل نمونه بخشی از این آزمون بود. اجرای GitHub Actions از گزارش تاریخی بازبینی شد.
- با تصویر `php:8.1-cli`، اتصال شبکه خاموش و مخزن فقط‌خواندنی در `/app`، اجرای `php wordpress/carmilla-bridge/tests/qa-manifest-staging-scenario.php` → خروج ۱، ۲۰/۲۲. دو انتظار مربوط به فعال بودن فروشگاه شکست خوردند. اجرای همان فایل با یک کلاس موقت خالی `WooCommerce` به‌عنوان پیش‌نیاز fixture → خروج ۰، ۲۲/۲۲. این مقایسه وابستگی تست به وجود WooCommerce را تأیید می‌کند. [پیش‌نیاز سورس](../../../wordpress/packages/carmilla-core/inc/Catalog/CapabilityResolver.php)
- روی همان تصویر، اجرای `smoke-manifest.php`، `smoke-manifest-security.php` و `smoke-legacy-migration.php` از مسیر `wordpress/carmilla-bridge/tests/` → هر سه خروج ۰.
- Spring Testcontainers، GitHub PR/Release، QA staging و ارتقای بسته‌های امضاشده در این نوبت دوباره اجرا نشدند. هیچ درخواست Firebase اجرا نشد.

هیچ کارت صف در این نوبت پیاده‌سازی نشد. وضعیت پذیرش ۱۰ کارت فاز ۰۳ و راهنمای تست جاری با شواهد بالا تطبیق داده شد. وضعیت کارت‌های فاز ۰۲ و گیت‌های سایر فازها بر اساس این ممیزی تغییر نکرد.

</div>
