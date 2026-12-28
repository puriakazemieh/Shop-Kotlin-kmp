# P03-MANIFEST-CODE-029A — قرارداد عملیاتی و fixture امضای Manifest v1

- Status: READY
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

- [ ] سند نسخه‌دار ترتیب فعال‌سازی، محل نگهداری و گردش کلید، رفتار کلید ناشناخته و وضعیت امن را توضیح دهد. پاسخ remote نباید بتواند منبع اعتماد خودش را تعیین کند.
- [ ] fixture مصنوعی با payload، بایت‌های canonical، کلید عمومی و نتیجهٔ مورد انتظار، قابل مصرف در PHP و KMP باشد. حالت معتبر، پاسخ فاقد `integrity` و تغییر یک فیلد پس از امضا مشخص و با ابزار استاندارد اعتبارسنجی شوند.
- [ ] نحوهٔ بازتولید، نسخهٔ ابزار آزمون، محدودیت‌های پلتفرم و شواهد تطبیق در `docs/evidence/P03-MANIFEST-CODE-029A/` ثبت شوند. کلید و اطلاعات محیط واقعی در مخزن یا گزارش ثبت نشوند.

## Completion record

هر سه پیش‌نیاز در صف `DONE` هستند. این کارت تنها زیرکارت `READY` است.
