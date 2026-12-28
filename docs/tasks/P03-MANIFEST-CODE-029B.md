# P03-MANIFEST-CODE-029B — انتشار Manifest امضاشده در WordPress

- Status: TODO
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029A
- Blocks: P03-MANIFEST-CODE-029G

## محدوده و خروجی

امضای v1 را در سازندهٔ پاسخ مشترک `client-manifest` در `wordpress/packages/carmilla-core/` وصل کن. Scope شامل همان endpoint، پیکربندی سمت سرور مطابق قرارداد 029A، آزمون‌ها و مستندات است. از کتابخانهٔ تثبیت‌شده استفاده کن. پوسته و افزونه باید از همان مسیر مشترک پاسخ دهند و اطلاعات کلید خصوصی در REST و ZIP منتشر نشود.

## پذیرش و شواهد

- [ ] fixture قرارداد با پاسخ صادرشده و امضای قابل اعتبارسنجی تطبیق داده شود. نبود پیکربندی لازم یا خطای امضا در محیطی که امضا اجباری است به پاسخ خطای تعریف‌شده در 029A برسد.
- [ ] در WordPress واقعی، Theme-only، Plugin-only و co-install هر سه پاسخ معتبر `200` بدهند. درخواست شرطی، تغییر قابلیت و تعویض کلید آزمایشی مطابق سیاست ETag در 029A آزموده شوند.
- [ ] نمونه‌های مصنوعی HTTP، فرمان‌ها، نتیجه و نسخهٔ بسته‌ها در `docs/evidence/P03-MANIFEST-CODE-029B/` ثبت شوند.

## بازگشت

نسخه و پیکربندی قبلی endpoint را مطابق ترتیب rollout مصوب برگردان و سناریوی سازگاری و وضعیت امن کلاینت را بررسی کن.
