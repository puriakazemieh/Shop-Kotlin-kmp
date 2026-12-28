<div dir="rtl" align="right">

# بازآزمایی فنی گیت ۰۳ پس از پذیرش Manifest

مبنای کد `0d302794` و ثبت پذیرش `1e44dd66`. چهار پیش‌نیاز `021`، `027`، `028` و والد `029` در `DONE` ثبت شدند. دامنهٔ اپ طبق اولویت مالک Android، Desktop، Web و PWA است. Spring در این فاز fixture قرارداد است و پذیرش iOS جداگانه باز است.

| معیار | نتیجهٔ فنی |
| --- | --- |
| دو پروفایل ساخت و جدایی برند | دو APK Debug با برند `carmila` و `BACKEND_PROFILE` به‌ترتیب `WORDPRESS` و `SPRING` ساخته شدند. |
| کنترل قابلیت و سیاست امضا | سابقهٔ ۳۳/۳۳ کنترل مسیر و HTTP از [گیت قبلی](report-20261228.md) و بازآزمایی امضای اجباری ۵۴/۵۴ روی APK و PWA فعلی در [029G](../P03-MANIFEST-CODE-029G/summary.md). کلیدها موقع ساخت در بیلد آزمایشی 029G تنظیم شدند. |
| مهاجرت در مسیر عادی | اجرای `verify-live.cjs` روی ZIPهای جاری WordPress چهار سناریوی شکست موقت و retry، فعال‌سازی، حفاظت canonical و ارتقای co-install را پاس کرد. [خروجی MariaDB](recheck-after-029-migration.json) |

از ریشهٔ مخزن اجرا شد. هر دو فرمان exit `0` داشتند.

```powershell
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain `
  '-Pkotlin.compiler.execution.strategy=in-process' `
  :androidApp:assembleWordpressDebug :androidApp:assembleSpringDebug `
  :androidApp:testWordpressDebugUnitTest :androidApp:testSpringDebugUnitTest `
  :composeApp:compileKotlinJvm :composeApp:compileKotlinJs `
  :composeApp:jvmTest --tests '*ManifestIntegrationWiringTest'
node docs/evidence/P03-MIGRATION-CODE-028/verify-live.cjs `
  .artifacts/P03-MANIFEST-CODE-029B .artifacts/P03-QA-MANUAL-027/woocommerce.8.9.3.zip
```

- APK پروفایل WordPress با SHA-256 `0328103f81e52c9d903c2400764508d62ca4045462e8899fc73c88031ad0979c`.
- APK پروفایل Spring با SHA-256 `e90f6a9438bf2fce8b1481697540b231913f201c1800e37daf759a76382b8d69`.

دو مانع فنی اجرای قبلی در محیط آزمایشی رفع شدند. کارت تا ثبت رأی مشخص مالک برای دامنهٔ بالا در `AWAITING_MANUAL_QA` است. محتوای گزارش `FAIL` قبلی به‌عنوان تاریخچه نگهداری می‌شود.

</div>
