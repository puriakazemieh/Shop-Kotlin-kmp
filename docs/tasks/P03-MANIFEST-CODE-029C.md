# P03-MANIFEST-CODE-029C — اعتبارسنجی مشترک امضا در bootstrap کلاینت

- Status: TODO
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: AI
- Parent: [P03-MANIFEST-CODE-029](P03-MANIFEST-CODE-029.md)
- Depends on: P03-MANIFEST-CODE-029A
- Blocks: P03-MANIFEST-CODE-029D, P03-MANIFEST-CODE-029E, P03-MANIFEST-CODE-029F

## محدوده و خروجی

مسیر مشترک `RemoteFeatureManifestClient` و bootstrap در `core/config/capabilities/` و `composeApp/` را به قرارداد 029A وصل کن. این کارت قرارداد verifier پلتفرمی، انتخاب کلید pin‌شده، سیاست رد پاسخ و رفتار cache را پوشش می‌دهد. استفاده از کتابخانهٔ پلتفرمی در کارت‌های D تا F و آزمون WordPress و کلاینت متصل در G انجام می‌شود.

## پذیرش و شواهد

- [ ] در حالت اجباری، پاسخ بدون `integrity`، با کلید ناشناخته یا با امضای نامعتبر قابلیت راه‌دور را فعال نکند. تغییر tenant یا مجموعهٔ کلید مورد اعتماد اجازهٔ استفاده از cache ناسازگار را ندهد.
- [ ] پاسخ معتبر و `304` فقط مطابق سیاست cache و اعتبار زمانی 029A پذیرفته شوند. رد امضا به وضعیت امن تعیین‌شده در ADR-004 منتهی شود.
- [ ] آزمون wiring با DI واقعی و verifier آزمایشی، کامپایل JVM و JS، فرمان‌ها و محدودیت‌ها در `docs/evidence/P03-MANIFEST-CODE-029C/` ثبت شوند. آزمون این کارت به‌عنوان تأیید verifier پلتفرمی معرفی نشود.
