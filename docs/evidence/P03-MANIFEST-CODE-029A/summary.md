<div dir="rtl" align="right">

# پذیرش قرارداد عملیاتی و fixture مشترک Manifest v1

۲۸ دسامبر ۲۰۲۶، آزمون‌گر Codex، شاخهٔ `feature` و کامیت مبنا `5880d1fa`. کارت `P03-MANIFEST-CODE-029A` پس از تأیید سه پیش‌نیاز `DONE` اجرا شد. [قرارداد عملیاتی](../../contracts/FEATURE_MANIFEST_SIGNING_V1_FA.md)

[fixture نسخهٔ ۱](manifest-signing-v1.json) همان ورودی هر دو آزمون است و SHA-256 آن `63b0adbb30ba7440f80c0e89efc3386010abf324ff1d167edafc9e0a70e519a1` است. نمونه شامل payload، بایت‌های canonical به‌صورت رشتهٔ UTF-8 و کلید عمومی آزمایشی است. امضاها با Sodium و کلیدهای موقتی مصنوعی ساخته شدند. فایل مشترک فقط کلیدهای عمومی را نگه می‌دارد.

| سناریو | PHP 8.1.34 و libsodium 1.0.18 | KMP/JVM و JCA در Temurin 17.0.17 |
| --- | --- | --- |
| WordPress معتبر با metadata یونیکد | پذیرفته شد | پذیرفته شد |
| Spring معتبر در fixture قرارداد | پذیرفته شد | پذیرفته شد |
| پاسخ فاقد `integrity` | رد شد | رد شد |
| تغییر یک flag بعد از امضا | امضا رد شد | امضا رد شد |
| `keyId` متعلق به پروفایل دیگر | کلید در مجموعهٔ جاری ناشناخته بود | کلید در مجموعهٔ جاری ناشناخته بود |
| tenant ناهماهنگ | رد شد | رد شد |
| پروفایل ناهماهنگ | رد شد | رد شد |
| نمونهٔ مستقل canonical JSON | بایت‌های مورد انتظار یکسان بودند | بایت‌های مورد انتظار یکسان بودند |

در KMP، harness از `RemoteFeatureManifestClient` و canonicalizer موجود استفاده کرد و بررسی واقعی امضا را با `Signature` در JDK 17 تزریق کرد. آزمون PHP همین بایت‌ها و نتیجهٔ اعتبارسنجی را با Sodium مقایسه کرد. زمان آزمایش در هر fixture ثابت است. CLI PHP و Gradle با exit ‏`0` پایان یافتند. گزارش JVM شامل ۲ آزمون fixture و ۷ آزمون موجود کلاینت، همگی موفق بود. [خروجی هر دو اجرا](verification.txt)

## بازتولید

فرمان‌ها از ریشهٔ مخزن `D:/Android/AndroidStudioProjects/kmp-shop` اجرا شدند. PHP فقط فایل‌های مخزن را از mount فقط‌خواندنی و بدون شبکه می‌خواند. اسکریپت Gradle فقط منبع آزمون JVM این پوشه را در همان اجرا وارد می‌کند.

```powershell
$evidence = 'docs/evidence/P03-MANIFEST-CODE-029A'
docker run --pull never --rm --network none -v "${PWD}:/app:ro" -w /app php:8.1-cli php "$evidence/verify-fixture.php"
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain `
  '-Pkotlin.compiler.execution.strategy=in-process' `
  --init-script "$evidence/verify-fixture.init.gradle" `
  :core:config:capabilities:jvmTest --tests '*RemoteFeatureManifestClientTest' --tests '*ManifestSigningFixtureTest'
```

برای تولید نمونهٔ مصنوعی جدید می‌توان همان فرمان PHP را با `--generate` اجرا کرد. کلید و امضای عمومی نمونهٔ جدید متفاوت خواهند بود و آزمون‌های بالا فایل ثبت‌شدهٔ فعلی را می‌خوانند. فراخوانی PHP با `-l` نیز موفق بود.

baseline شامل ۷ آزمون موجود کلاینت با exit ‏`0` بود. اولین تلاش برای افزودن fixture به JVM پیش از ساخت source set متوقف شد. پس از تنظیم lazy در init script، هر ۹ آزمون پاس شدند.

این ارزیابی، سازگاری fixture و رفتار کلاینت JVM در محیط آزمون را پوشش می‌دهد. اجرای endpoint امضاشدهٔ WordPress و اعتبارسنجی بیلدهای Android، Web/PWA و iOS در زیرکارت‌های مربوط انجام می‌شود.

</div>
