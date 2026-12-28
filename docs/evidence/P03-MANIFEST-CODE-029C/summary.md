<div dir="rtl" align="right">

# پذیرش اعتبارسنجی امضای Manifest در bootstrap کلاینت

۲۸ دسامبر ۲۰۲۶ · Codex · Windows و Temurin 17.0.17 · شاخهٔ `feature` و مبنای `d03e4480`. پیش‌نیاز `029A` در صف `DONE` بود و پس از کامیت مستقل `029B`، این کارت از `TODO` به `READY` رفت. آزمون از قرارداد و نمونهٔ مشترک `029A` استفاده می‌کند. [قرارداد امضا](../../contracts/FEATURE_MANIFEST_SIGNING_V1_FA.md) · [نمونهٔ مشترک](../P03-MANIFEST-CODE-029A/manifest-signing-v1.json)

## رفتار تأییدشده

ماژول Koin مورد استفادهٔ اپ، پیکربندی قابل اعتماد `ManifestSigningTrust` و `ManifestSignatureVerifier` را به کلاینت مشترک تزریق می‌کند. وجود پیکربندی اعتماد، بررسی اجباری را از ابتدای bootstrap فعال می‌کند. verifier آزمایشی JCA امضای جداشدهٔ Ed25519 را روی بایت‌های canonical بررسی کرد. تا پایان اولین اعتبارسنجی، store فقط `content.blog` را در صورت مجاز بودن تنظیم محلی فعال نگه می‌دارد. همین حالت امن `F0` هنگام رد پاسخ اعمال می‌شود. [ADR-004](../../architecture/adr/ADR-004-FEATURE-MANIFEST-V1.md)

| ورودی یا وضعیت | مشاهده |
| --- | --- |
| `200` امضاشده با کلید مورد اعتماد | منبع `REMOTE`، اعمال قابلیت در سقف بیلد، ثبت اثر تأیید و ETag در کش |
| `304` با ETag همان درخواست و کش معتبر | منبع `LAST_KNOWN_GOOD`، بدون تمدید انقضا |
| خطای اتصال یا HTTP `503` در زمان اعتبار کش | حفظ قابلیت‌های رکورد امضاشده با منبع `LAST_KNOWN_GOOD` |
| انقضای کش حین دریافت `304` | بازگشت به `F0`، حذف رکورد و درخواست بعدی بدون `If-None-Match` |
| نبود `integrity`، تغییر flag پس از امضا، Base64URL نامعتبر، کلید ناشناخته یا tenant متفاوت در پاسخ | رد پاسخ، پاک‌کردن کش قبلی و بازگشت به `F0` |
| `304` بدون ETag، با ETag متفاوت یا از origin دیگر | پاک‌کردن رکورد، بازگشت به `F0` و حذف `If-None-Match` از درخواست بعدی |
| HTTP `403` یا JSON نامعتبر | پاک‌کردن رکورد و بازگشت به `F0` |
| تغییر نسخهٔ مجموعهٔ اعتماد، حذف pin، تغییر tenant یا origin، یا origin نامعتبر | کش قبلی در bootstrap استفاده نشد و ETag آن ارسال نشد |
| کش قدیمی بدون اثر تأیید، `304` بدون درخواست شرطی یا نبود verifier | قابلیت راه‌دور فعال نشد. در نبود verifier، bootstrap درخواست شبکه هم نفرستاد. |
| `200` معتبر و سپس `302` روی HTTP واقعی محلی | ماژول تولید Koin از Ktor واقعی استفاده کرد. Manifest معتبر پذیرفته شد، مقصد redirect هیچ درخواستی نگرفت و پاسخ `302` کش را پاک کرد. |

ETag تنها با رکورد امضاشده و همان محدودهٔ اعتماد استفاده می‌شود. عمر رکورد کمینهٔ TTL محلی و زمان انقضای امضاشده است. مسیر درخواست اجباری redirect را غیرفعال می‌کند تا origin پاسخ قابل اتکا بماند. [HTTP 304](https://www.rfc-editor.org/rfc/rfc9110.html#name-304-not-modified) · [رفتار redirect در موتور JS نسخهٔ Ktor 3.3.3](https://raw.githubusercontent.com/ktorio/ktor/3.3.3/ktor-client/ktor-client-core/js/src/io/ktor/client/engine/js/JsUtils.kt)

## بازتولید و محدوده

فرمان از ریشهٔ مخزن اجرا شد. init script آزمون‌های نمونهٔ مشترک را تنها برای همین اجرا به JVM اضافه می‌کند.

```powershell
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain `
  '-Pkotlin.compiler.execution.strategy=in-process' `
  --init-script docs/evidence/P03-MANIFEST-CODE-029A/verify-fixture.init.gradle `
  :core:config:capabilities:jvmTest :composeApp:jvmTest `
  :composeApp:compileKotlinJvm :composeApp:compileKotlinJs
```

آزمون جدید الزام امضا بدون verifier روی کد مبنا شکست خورد و بعد از اصلاح پاس شد. در اجرای نهایی هر ۶۵ آزمون ماژول قابلیت‌ها و هر ۳۰ آزمون Compose/JVM پاس شدند. کامپایل JVM و JS نیز موفق بود. [خروجی](verification.txt)

تحلیل GitNexus برای `remoteManifestModule` یک فراخوان مستقیم (`initKoin`) و یک جریان متأثر در Shop با ریسک `LOW` گزارش کرد. نتیجهٔ کلاینت، transport، coordinator و کش `UNKNOWN` بود. مسیر ساخت ماژول، تزریق Koin، به‌روزرسانی store در اپ و مصرف store در شبکه با سورس بررسی شد.

این اجرا verifier آزمایشی JCA، HTTP روی loopback و transport شبیه‌سازی‌شده برای سایر خطاها را پوشش می‌دهد. بیلدهایی که پیکربندی مورد اعتماد را تزریق نمی‌کنند، همچنان در حالت سازگاری اجرا می‌شوند. adapter و پیکربندی انتشار در کارت‌های `029D` تا `029F` و آزمون سراسری با WordPress در `029G` پوشش داده می‌شوند.

</div>
