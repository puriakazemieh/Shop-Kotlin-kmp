# P03-MANIFEST-CODE-029D — verifier در Android و Desktop/JVM

- Status: DONE
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029C
- Blocks: P03-MANIFEST-CODE-029G

## محدوده و پذیرش

verifier مصوب 029A را با کتابخانهٔ تثبیت‌شده در ورودی‌های Android و Desktop/JVM وصل کن. تغییر به source setهای همین دو هدف، تنظیمات ضروری راه‌اندازی و آزمون‌های مربوط محدود است.

- [x] APK واقعی روی Android API 24 و API 31 و تصویر اجرایی Desktop/JVM روی Windows پاسخ معتبر را پذیرفتند. پاسخ فاقد امضا و پاسخ دست‌کاری‌شده در هر سه محیط به حالت امن منتهی شدند.
- [x] خروجی build، مشخصات شبیه‌ساز و میزبان، مسیر bootstrap، اثر انگشت بیلد و نتیجهٔ مثبت و منفی در [شواهد 029D](../evidence/P03-MANIFEST-CODE-029D/summary.md) ثبت شدند.

## Completion record

در ۲۸ دسامبر ۲۰۲۶، کارت پس از تأیید پیش‌نیاز `029C` از `READY` به `DONE` رسید. شش بررسی HTTP و UI روی Android، سه بررسی HTTP و UI روی Desktop و پنج آزمون JVM پاس شدند. تصویر اجرایی Windows با JAR خروجی Compose و `jpackage` ساخته شد. [گزارش و محدودیت‌های اجرا](../evidence/P03-MANIFEST-CODE-029D/summary.md)
