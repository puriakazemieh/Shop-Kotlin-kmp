# P03-MANIFEST-CODE-029A — قرارداد عملیاتی و fixture امضای Manifest v1

- Status: DONE
- Phase/Area/Type: P03 / MANIFEST / CONTRACT
- Priority/Risk/Size: P0 / HIGH / S
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-ADR-001, P03-MANIFEST-CODE-011B, P03-QA-MANUAL-027
- Blocks: P03-MANIFEST-CODE-029B, P03-MANIFEST-CODE-029C

## محدوده و خروجی

قرارداد پذیرفته‌شدهٔ [ADR-004](../architecture/adr/ADR-004-FEATURE-MANIFEST-V1.md) را برای producer وردپرس و verifier کلاینت قابل پیاده‌سازی کن. خروجی این کارت سند و fixture مصنوعی زیر `docs/` است. محل پیکربندی کلید سمت سرور، منبع مورد اعتماد کلید عمومی در کلاینت، تطبیق `keyId` با پروفایل و tenant، گردش کلید، ترتیب عرضه و رفتار cache و ETag را مشخص کن.

تطبیق نسخهٔ قرارداد، canonical JSON و کدگذاری بایت‌ها را با پیاده‌سازی موجود KMP بررسی کن. برای PHP، JVM/Android، Web/PWA و iOS مسیر استفاده از کتابخانهٔ تثبیت‌شده و محیط لازم برای آزمون را در همین سند مشخص کن. سیاست اجرای اجباری در این مرحله تغییر نمی‌کند. Spring در فاز ۰۳ با fixture قرارداد پوشش داده می‌شود.

## پذیرش و شواهد

- [x] سند نسخه‌دار ترتیب فعال‌سازی، محل نگهداری و گردش کلید، رفتار کلید ناشناخته و وضعیت امن را توضیح می‌دهد. پاسخ remote منبع اعتماد را تعیین نمی‌کند. [قرارداد عملیاتی](../contracts/FEATURE_MANIFEST_SIGNING_V1_FA.md)
- [x] همان fixture مصنوعی با PHP/Sodium و کلاینت KMP/JVM اعتبارسنجی شد. هفت سناریو و تطبیق بایت‌های canonical در هر دو اجرا پاس شدند. [نتایج](../evidence/P03-MANIFEST-CODE-029A/summary.md)
- [x] نحوهٔ بازتولید، نسخهٔ ابزار آزمون، محدودیت‌های پلتفرم و شواهد تطبیق ثبت شدند. fixture فقط دادهٔ مصنوعی و کلید عمومی دارد.

## Completion record

در ۲۸ دسامبر ۲۰۲۶، پس از تأیید سه پیش‌نیاز، کارت اجرا و `DONE` شد. PHP و KMP/JVM هر دو با exit ‏`0` پایان یافتند. نتیجهٔ دو آزمون fixture و هفت آزمون موجود KMP موفق بود. [شواهد و بازتولید](../evidence/P03-MANIFEST-CODE-029A/summary.md)
