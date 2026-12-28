# P03-MANIFEST-CODE-029 — امضای اجباری Manifest v1 در مسیر عادی

- Status: DONE
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / L
- Owner: BOTH
- Depends on: P03-MANIFEST-CODE-029G
- Blocks: P03-MANIFEST-GATE-022

## هدف و شواهد مبنا

مسیر عادی باید طبق ADR-004 از WordPress پاسخ v1 با `integrity` معتبر دریافت کند و آن را در startup کلاینت اعتبارسنجی کند. در بازآزمایی، پاسخ HTTP فاقد `integrity` بود و تزریق عادی کلاینت verifier یا الزام امضا ندارد. [شاهد گیت](../evidence/P03-MANIFEST-GATE-022/report-20261228.md) · [قرارداد Manifest](../architecture/adr/ADR-004-FEATURE-MANIFEST-V1.md)

## ترتیب زیرکارت‌ها

| زیرکارت | اندازه | خروجی |
| --- | --- | --- |
| [029A](P03-MANIFEST-CODE-029A.md) | S | قرارداد عملیاتی و fixture مشترک |
| [029B](P03-MANIFEST-CODE-029B.md) | M | انتشار پاسخ امضاشدهٔ مشترک WordPress |
| [029C](P03-MANIFEST-CODE-029C.md) | M | سیاست اعتبارسنجی و cache در bootstrap مشترک کلاینت |
| [029D](P03-MANIFEST-CODE-029D.md) | M | verifier و آزمون Android و Desktop/JVM |
| [029E](P03-MANIFEST-CODE-029E.md) | M | verifier و آزمون Web/PWA |
| [029F](P03-MANIFEST-CODE-029F.md) | M | verifier و آزمون iOS |
| [029G](P03-MANIFEST-CODE-029G.md) | M | پذیرش انتها‌به‌انتها و تأیید اجرای اجباری |

والد پس از 029G صرفاً پذیرش شواهد زیرکارت‌ها را ثبت می‌کند. مهاجرت Bridge در کارت مستقل `P03-MIGRATION-CODE-028` انجام شده است. وضعیت کارت‌ها و پیش‌نیاز اجرای هر یک در [صف](../tasks.md) ثبت شده است.

## پذیرش والد

- [x] پاسخ مشترک افزونه، پوسته و نصب هم‌زمان مطابق ADR-004 اعتبارسنجی می‌شود.
- [x] بیلدهای واقعی در دامنهٔ مصوب پاسخ معتبر را اعمال می‌کنند و پاسخ فاقد امضا یا نامعتبر را رد می‌کنند.
- [x] خروجی HTTP، UI و آزمون خودکار با دادهٔ مصنوعی در `docs/evidence/P03-MANIFEST-CODE-029/` ثبت و برای بازآزمایی گیت آماده است.

## Completion record

پذیرش شواهد Android، Desktop، Web و PWA پس از اتمام `029G` ثبت شد. به درخواست مالک، `029F` و ارزیابی iOS جداگانه باز می‌مانند. در محیط آزمون، امضا با تنظیم signer وردپرس و pin در مسیر عادی ساخت کلاینت اجباری شد. رأی گیت `022` در کارت خودش ثبت می‌شود. [گزارش پذیرش](../evidence/P03-MANIFEST-CODE-029/summary.md)
