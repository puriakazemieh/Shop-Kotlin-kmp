# P03-MANIFEST-CODE-029E — verifier در Web/PWA

- Status: DONE
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029C
- Blocks: P03-MANIFEST-CODE-029G

## محدوده و پذیرش

verifier مصوب 029A را با API یا کتابخانهٔ تثبیت‌شده در bootstrap خروجی JS وصل کن. دامنه شامل Web و PWA، آزمون مرورگری و مستندات همان مسیر است.

- [x] همان بیلد در Chrome و Edge روی origin مورد اعتماد پاسخ معتبر را پذیرفت و برای پاسخ فاقد امضا یا دست‌کاری‌شده به حالت امن رفت. reload، Service Worker و `304` روی کش تأییدشده و بدون آن بررسی شدند.
- [x] فرمان‌ها، نسخه‌های مرورگر، اثر انگشت بیلد، تصاویر UI و رویدادهای HTTP در [شواهد 029E](../evidence/P03-MANIFEST-CODE-029E/summary.md) ثبت شدند.

## Completion record

در ۲۸ دسامبر ۲۰۲۶، پس از تأیید پیش‌نیاز `029C`، کارت از `READY` به `DONE` رسید. هر ۲۶ سناریوی مرورگر و هر ۶۳ آزمون JVM ماژول قابلیت‌ها پاس شدند. کامپایل پیش‌فرض JS هم موفق بود و بیلد نهایی با pin همان اثر انگشت خروجی آزموده‌شده را داشت. [گزارش آزمون](../evidence/P03-MANIFEST-CODE-029E/summary.md)
