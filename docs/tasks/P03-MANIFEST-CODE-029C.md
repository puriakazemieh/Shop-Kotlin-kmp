# P03-MANIFEST-CODE-029C — اعتبارسنجی مشترک امضا در bootstrap کلاینت

- Status: DONE
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029A
- Blocks: P03-MANIFEST-CODE-029D, P03-MANIFEST-CODE-029E, P03-MANIFEST-CODE-029F

## محدوده و خروجی

مسیر مشترک `RemoteFeatureManifestClient` و bootstrap در `core/config/capabilities/` و `composeApp/` را به قرارداد 029A وصل کن. این کارت قرارداد verifier پلتفرمی، انتخاب کلید pin‌شده، سیاست رد پاسخ و رفتار cache را پوشش می‌دهد. استفاده از کتابخانهٔ پلتفرمی در کارت‌های D تا F و آزمون WordPress و کلاینت متصل در G انجام می‌شود.

## پذیرش و شواهد

- [x] در مسیر اجباری، پاسخ بدون `integrity`، با کلید ناشناخته یا با امضای نامعتبر رد شد. تغییر tenant، origin یا مجموعهٔ کلید، استفاده از کش ناسازگار را متوقف کرد.
- [x] پاسخ معتبر و `304` مطابق سیاست کش و اعتبار زمانی 029A پذیرفته شدند. رد امضا کش را پاک کرد و bootstrap به `F0` برگشت.
- [x] wiring با DI واقعی و verifier آزمایشی تأیید شد. آزمون HTTP محلی، کامپایل JVM و JS، فرمان‌ها و محدودیت‌ها در [شواهد 029C](../evidence/P03-MANIFEST-CODE-029C/summary.md) ثبت شدند.

## Completion record

در ۲۸ دسامبر ۲۰۲۶، پس از تأیید پیش‌نیاز `029A`، کارت از `READY` به `DONE` رسید. هر ۶۵ آزمون ماژول قابلیت‌ها و هر ۳۰ آزمون Compose/JVM پاس شدند و کامپایل JVM و JS موفق بود. verifier اجرایی هر پلتفرم و آزمون WordPress در زیرکارت‌های مربوط انجام می‌شوند. [گزارش آزمون](../evidence/P03-MANIFEST-CODE-029C/summary.md)
