# P03-MANIFEST-CODE-029D — verifier در Android و Desktop/JVM

- Status: TODO
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029C
- Blocks: P03-MANIFEST-CODE-029G

## محدوده و پذیرش

verifier مصوب 029A را با کتابخانهٔ تثبیت‌شده در ورودی‌های Android و Desktop/JVM وصل کن. تغییر به source setهای همین دو هدف، تنظیمات ضروری راه‌اندازی و آزمون‌های مربوط محدود است.

- [ ] بیلد واقعی Android روی حداقل API پشتیبانی‌شده در محیط آزمون، و بیلد Desktop/JVM روی میزبان نماینده، fixture معتبر را بپذیرند و پاسخ فاقد امضا یا با امضای نامعتبر را رد کنند.
- [ ] خروجی build، مشخصات شبیه‌ساز و میزبان، مسیر bootstrap، اثر انگشت بیلد و نتیجهٔ مثبت و منفی در `docs/evidence/P03-MANIFEST-CODE-029D/` ثبت شوند.
