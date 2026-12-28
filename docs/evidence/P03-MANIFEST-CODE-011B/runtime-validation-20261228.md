<div dir="rtl" align="right">

# P03-MANIFEST-CODE-011B — ساعت، نسخه و رد Manifest در کلاینت

- **تاریخ و اجرا:** ۲۸ دسامبر ۲۰۲۶، Codex، Windows و Gradle 8.14.3.
- **مبنای سورس:** `141a8049` به‌علاوهٔ تغییرهای موجود کاربر. `P03-MANIFEST-CODE-011A` در صف و کارت `DONE` بود. فقط `011B` به `READY` رفت.
- **محدوده:** اتصال دادهٔ build/runtime به اعتبارسنج موجود و جلوگیری از استفادهٔ دوباره از cache پس از انقضای Manifest یا اعلام نیاز به نسخهٔ بالاتر.

## تغییر اجرا

- زمان اعتبارسنج از `Clock.System.now()` هنگام دریافت خوانده می‌شود. Android نسخه را از `BuildConfig.VERSION_NAME` و iOS از `CFBundleShortVersionString` می‌گیرد. برای Web/PWA و Desktop، نسخهٔ بیلد در `GeneratedProductSpecs` درج می‌شود و با نسخهٔ بستهٔ Desktop منبع مشترک دارد. برای نسخهٔ دو‌بخشی بستهٔ بومی مانند `2.4`، مقایسه معادل `2.4.0` است. فرمت حداقل نسخهٔ سرویس همچنان سه‌بخشی است.
- `expiresAt` سقف اعتبار آخرین Manifest موفق در cache است. در زمان پاسخ، انقضای cache دوباره بررسی می‌شود؛ در صورت رسیدن به مهلت، پاسخ `304` دادهٔ قبلی را برنمی‌گرداند. اگر سرویس حداقل نسخهٔ بالاتر اعلام کند، cache همان namespace پاک و پیکربندی امن محلی فعال می‌شود.
- تست HTTP از همان ماژول ثبت‌شده در راه‌اندازی برنامه و `KtorRemoteManifestTransport` استفاده می‌کند. سرور آزمایشی JVM فقط روی loopback و پورت موقت گوش می‌دهد. وابستگی به حساب، API بیرونی، تنظیمات یا دادهٔ مشتری ندارد.

## معیار آزمون

| سناریو | انتظار مشاهده‌شده در پذیرش |
|---|---|
| پاسخ `200` با تاریخ پایان در گذشته | اعتبارسنج با ساعت واقعی خطای انقضا می‌دهد. |
| برنامهٔ `2.4` با حداقل `2.4.0` | Manifest معتبر پذیرفته می‌شود. |
| همان برنامه با حداقل `2.4.1` | Manifest رد و نیاز به نسخهٔ بالاتر ثبت می‌شود. |
| cache معتبر هنگام درخواست، سپس `304` در لحظهٔ انقضا | پیکربندی محلی استفاده می‌شود و درخواست بعدی ETag منقضی را نمی‌فرستد. |
| پس از یک پاسخ معتبر، سرویس حداقل نسخه را بالا می‌برد | پاسخ جدید رد می‌شود، cache همان namespace پاک می‌شود و پیکربندی محلی اعمال می‌شود. |

## بازبینی اثر تغییر

GitNexus روی ایندکس `141a804` ریسک `CRITICAL` برای `initKoin` و `MainViewController` گزارش کرد. کرانهٔ ورود Android، iOS، JVM و Web از سورس تطبیق داده شد. برای client، coordinator و subtypeهای نتیجه، graph به دلیل مرزهای DI یا dispatch نتیجهٔ `UNKNOWN` داد؛ ساخت نمونه، مصرف‌کنندهٔ تولیدی و آزمون‌ها با جست‌وجوی سورس بررسی شدند. `detect-changes --scope all --repo .` با exit 0 و ریسک critical اجرا شد. خروجی شامل تغییرهای قبل از این کارت نیز بود.

## اجرای آزمون‌ها

1. پیش از اصلاح: `./gradlew.bat --offline --console=plain :core:config:capabilities:jvmTest --tests '*FeatureManifestBootstrapCoordinatorTest'`. نتیجه ۳/۵ و exit 1. دو شکست مربوط به استفادهٔ دوباره از cache منقضی و fallback به cache بعد از حداقل نسخهٔ بالاتر بودند. [خروجی پایه](runtime-before.log)
2. پس از اصلاح: `./gradlew.bat --offline --console=plain :core:config:capabilities:jvmTest :composeApp:jvmTest :composeApp:compileKotlinJs :androidApp:testWordpressDebugUnitTest :androidApp:testSpringDebugUnitTest`، exit 0. capabilities JVM ‏۶۲/۶۲، Compose JVM ‏۲۴/۲۴ شامل دو آزمون HTTP واقعی، و هر flavor اندروید ‏۵/۵ پاس شدند. کامپایل Kotlin/JS و Kotlin JVM موفق بود. [گزیدهٔ خروجی و شمارش XML](runtime-verification.log)
3. بررسی نهایی `git diff --check` موفق بود. میزبان بیلد Windows بود و باینری iOS ساخته نشد. آزمون کلاینت از Compose JVM و سرور loopback استفاده کرد؛ تولید و اتصال امضای عملیاتی و QA فاز P03 در پذیرش این کارت وارد نشدند.

برای برگشت، patch همین کارت را در startup کلاینت و capabilities برگردانید و artifact هدف را بازسازی کنید. cache تغییرکرده در حافظه است و rollback دیتابیس لازم ندارد.

</div>
