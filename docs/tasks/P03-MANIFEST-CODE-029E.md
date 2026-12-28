# P03-MANIFEST-CODE-029E — verifier در Web/PWA

- Status: TODO
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029C
- Blocks: P03-MANIFEST-CODE-029G

## محدوده و پذیرش

verifier مصوب 029A را با API یا کتابخانهٔ تثبیت‌شده در bootstrap خروجی JS وصل کن. دامنه شامل Web و PWA، آزمون مرورگری و مستندات همان مسیر است.

- [ ] همان بیلد واقعی مرورگر روی origin مورد اعتماد، fixture معتبر را بپذیرد و در پاسخ فاقد امضا یا نامعتبر به وضعیت امن برود. در PWA رفتار reload، Service Worker و `304` با سیاست cache 029A سازگار باشد.
- [ ] فرمان‌ها، نسخهٔ مرورگر، اثر انگشت بیلد، نتیجهٔ UI و رویدادهای HTTP بدون دادهٔ حساس در `docs/evidence/P03-MANIFEST-CODE-029E/` ثبت شوند.
