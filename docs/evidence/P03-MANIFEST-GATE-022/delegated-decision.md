<div dir="rtl" align="right">

# رأی گیت Manifest در دامنهٔ Android و Web/PWA

- نتیجهٔ گیت: `PASS` برای Android و Web/PWA در دامنهٔ فاز ۰۳. دامنه‌های Desktop، macOS و iOS در این رأی بررسی نشدند.
- تصمیم‌گیر: Codex، با تفویض تصمیم و آزمون از سوی مالک محصول در درخواست جاری. مبنای بازبینی `17400363`، تاریخ محلی ۲۸ دسامبر ۲۰۲۶.
- دامنهٔ backend: WordPress واقعی در Theme-only، Bridge-only و co-install. Spring در دامنهٔ قرارداد و بیلد Android این فاز است. پذیرش Spring تولیدی در P15 باقی است.

هر چهار پیش‌نیاز صف پیش از ثبت رأی `DONE` بودند. قرارداد و گزارش شکست پیشین، بازآزمایی فنی گیت و شواهد 029G بازبینی شدند. دادهٔ خام شامل ۳۳ مشاهدهٔ سرور و ۵۴ سناریوی UI/HTTP است. بررسی مجدد evidence و SHA-256 باینری APK و `composeApp.js` همان بیلدها را به گزارش متصل کرد. آزمون اجرای زندهٔ Android/PWA برای همان بیلدها در 029G ثبت شده است.

مهاجرت دوباره روی ZIPهای `P07-SEED-DATA-003` و WordPress 6.4.3، WooCommerce 8.9.3، PHP 8.1.27 و MariaDB 10.6.28 در Docker و با دادهٔ مصنوعی اجرا شد. شکست موقت مسیر نوشتن، ادامه در درخواست عادی بعدی، حفظ گزینهٔ canonical و حالت نصب هم‌زمان بررسی شدند. [شواهد مهاجرت جاری](delegated-migration.json) · [شواهد دو بیلد و SHA](recheck-after-029.md) · [بازبینی ماتریس rollout](../P03-MANIFEST-CODE-029G/summary.md)

```powershell
node docs/evidence/P03-MANIFEST-CODE-029/verify-evidence.cjs
Get-FileHash -Algorithm SHA256 .artifacts/P03-MANIFEST-CODE-029G/carmilla.apk,.artifacts/P03-MANIFEST-CODE-029G/pwa/composeApp.js
node docs/evidence/P03-MIGRATION-CODE-028/verify-live.cjs .artifacts/P07-SEED-DATA-003 .artifacts/P03-QA-MANUAL-027/woocommerce.8.9.3.zip
```

فرمان‌های Node با exit `0` تمام شدند. SHAها با گزارش 029G برابر بودند. این رأی scoped برای گیت ۰۳ است و تصمیم انتشار تجاری را در بر نمی‌گیرد.

آزمون تکمیلی Android، نصب همین APK و دو راه‌اندازی سرد با توقف اجباری میان آن‌ها را روی API 31 تأیید کرد. [فرمان‌ها و نتیجه](android-restart-smoke.md)

</div>
