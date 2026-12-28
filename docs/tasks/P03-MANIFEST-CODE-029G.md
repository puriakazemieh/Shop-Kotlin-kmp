# P03-MANIFEST-CODE-029G — پذیرش انتها‌به‌انتها و اجرای سیاست اجباری

- Status: TODO
- Phase/Area/Type: P03 / MANIFEST / QA
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029B, P03-MANIFEST-CODE-029D, P03-MANIFEST-CODE-029E, P03-MANIFEST-CODE-029F
- Blocks: P03-MANIFEST-CODE-029

## محدوده و پذیرش

ترتیب rollout 029A را در محیط ایزوله اجرا و سیاست اجباری را از مسیر عادی بیلد و پیکربندی تأیید کن. این کارت پذیرش فنی و اتصال تنظیمات ضروری را پوشش می‌دهد. Spring با fixture قرارداد اجرا می‌شود و انتشار Production در دامنه نیست.

- [ ] در Theme-only، Plugin-only و co-install، PWA واقعی و Android نماینده Manifest امضاشده را اعمال کنند. پاسخ فاقد امضا یا نامعتبر رد شود و استفاده از `304` یا cache اعتماد به پاسخ را دور نزند.
- [ ] شواهد پلتفرمی D، E و F با همان قرارداد و سیاست اجباری تطبیق داده و سناریوی قطع شبکه، restart و تغییر کلید آزمایشی ثبت شود. گزارش نشان دهد در نبود کلید مورد اعتماد یا پاسخ معتبر، مسیر حساس بسته می‌ماند.
- [ ] ماتریس HTTP و UI، نسخه‌ها، اثر انگشت بیلدها، فرمان‌ها و نتیجه در `docs/evidence/P03-MANIFEST-CODE-029G/` ثبت شوند. گزارش ورودی پذیرش والد است و رأی گیت 022 را تغییر نمی‌دهد.
