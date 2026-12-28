# P03-MANIFEST-CODE-029B — انتشار Manifest امضاشده در WordPress

- Status: DONE
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029A
- Blocks: P03-MANIFEST-CODE-029G

## محدوده و خروجی

امضای v1 را در سازندهٔ پاسخ مشترک `client-manifest` در `wordpress/packages/carmilla-core/` وصل کن. Scope شامل همان endpoint، پیکربندی سمت سرور مطابق قرارداد 029A، آزمون‌ها و مستندات است. از کتابخانهٔ تثبیت‌شده استفاده کن. پوسته و افزونه باید از همان مسیر مشترک پاسخ دهند و اطلاعات کلید خصوصی در REST و ZIP منتشر نشود.

## پذیرش و شواهد

- [x] بایت‌های canonical با fixture قرارداد تطبیق داده شدند و امضای پاسخ واقعی با verifier مستقل معتبر بود. فقدان یا نامعتبر بودن کلید و ناهماهنگی origin یا tenant با `503` و `no-store` پاسخ داده شدند.
- [x] در WordPress واقعی، Theme-only، Plugin-only و co-install هر کدام ۱۱/۱۱ بررسی پاس شدند. `304`، تغییر قابلیت و گردش کلید با ETag جدید تأیید شدند.
- [x] نمونه‌های مصنوعی HTTP، فرمان‌ها، نتیجه و اثر انگشت بسته‌ها در [شواهد 029B](../evidence/P03-MANIFEST-CODE-029B/summary.md) ثبت شدند.

## بازگشت

نسخه و پیکربندی قبلی endpoint را مطابق ترتیب rollout مصوب برگردان و سناریوی سازگاری و وضعیت امن کلاینت را بررسی کن.

## Completion record

در ۲۸ دسامبر ۲۰۲۶، کارت پس از تأیید پیش‌نیاز `029A` از `READY` به `DONE` رسید. ۳۳/۳۳ بررسی HTTP، تطبیق canonical، PHP lint، smoke دسترسی و Plugin Check پاس شدند. سیاست اعتبارسنجی کلاینت در کارت `029C` باقی است. [گزارش آزمون](../evidence/P03-MANIFEST-CODE-029B/summary.md)
