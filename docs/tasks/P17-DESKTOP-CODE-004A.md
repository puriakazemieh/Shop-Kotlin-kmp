# P17-DESKTOP-CODE-004A — هویت ثابت بسته و SKU

- Status: DONE
- Phase/Area/Type: P17 / DESKTOP / CODE
- Priority/Risk/Size: P0/HIGH / S
- Owner: AI
- Completion authority: AI
- Parent: [P17-DESKTOP-CODE-004](P17-DESKTOP-CODE-004.md)
- Depends on: P17-DESKTOP-BIZ-001

## Scope

در `createDistributable` و بستهٔ بومی، گزینهٔ desktopSku از تنظیمات محصول معتبر انتخاب و در کد JVM بسته تثبیت شود. هویت بسته از شناسهٔ محصول بیاید و کلید نامعتبر در Gradle رد شود. انتشار یا اجرای backend خارج از محدوده است.

دامنهٔ فایل‌ها: composeApp/**، در B همچنین core/** در مسیر نشست و پیکربندی، docs/** برای صف و شواهد. [قرارداد محصولات](../INDEPENDENT_PRODUCTS_SPEC_FA.md)، [ADR-006](../architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md) و RTK اعمال می‌شوند. از secret، دادهٔ واقعی، انتشار و تغییر Production استفاده نشود.

## Acceptance Criteria

- [x] روی مک دو SKU با همان منبع بساز. نام، شناسهٔ Info.plist، نسخه و تنظیم تثبیت‌شده را در بسته بررسی کن. با اجرای یک بسته و brand/api محلی ناسازگار، ثابت کن override رعایت نمی‌شود. jvmTest و compileKotlinJs را اجرا کن. ساخت بدون گزینه همچنان برای اجرای توسعه ممکن است.
- [x] دستور، نتیجه، سیستم، SKU و محدودیت‌ها در گزارش بازتولیدپذیر ثبت شده‌اند. تغییر فایل کاربر حفظ شده است.

## Evidence and rollback

شواهد در `docs/evidence/P17-DESKTOP-CODE-004A/summary.md`. خروجی‌های محلی تولیدی commit نشوند. بازگشت با revert تغییر همین کارت و حذف artifact آزمایشی از مسیر موقت قابل انجام است.

## Completion record

- Started at: 2027-01-01
- Completed at: 2027-01-01
- Commands and exit codes: Gradle JVM/JS و هر دو DMG (0)، رد SKU ناشناخته (1)، بررسی بسته و شروع هر دو (0).
- Evidence paths: [summary](../evidence/P17-DESKTOP-CODE-004A/summary.md)
- Remaining risks/blockers: نشست و دو tenant در B. نصب‌ و backendهای واقعی در C.
- Final status: DONE
