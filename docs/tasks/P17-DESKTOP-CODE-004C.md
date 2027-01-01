# P17-DESKTOP-CODE-004C — آزمون بسته و میزبان واقعی

- Status: TODO
- Phase/Area/Type: P17 / DESKTOP / CODE
- Priority/Risk/Size: P0/HIGH / M
- Owner: AI
- Completion authority: AI
- Parent: [P17-DESKTOP-CODE-004](P17-DESKTOP-CODE-004.md)
- Depends on: P17-DESKTOP-CODE-004B, P17-DESKTOP-DISC-002, P17-DESKTOP-ADR-003

## Scope

بستهٔ همین کلاینت روی اهداف مصوب و backend مستقیم Spring و سه ترکیب وردپرس آزمایش شود. مراحل نصب، نسخه و تنظیمات مصنوعی ثبت شوند.

دامنهٔ فایل‌ها: composeApp/**، در B همچنین core/** در مسیر نشست و پیکربندی، docs/** برای صف و شواهد. [قرارداد محصولات](../INDEPENDENT_PRODUCTS_SPEC_FA.md)، [ADR-006](../architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md) و RTK اعمال می‌شوند. از secret، دادهٔ واقعی، انتشار و تغییر Production استفاده نشود.

## Acceptance Criteria

- [ ] نتیجهٔ واقعی نصب native، شروع و اتصال برای هر ترکیب پشتیبانی‌شده، دو tenant و خروجی قابلیت‌ها با fingerprint و نتیجهٔ سناریو ثبت شود. fallback توسعه یا fixture جایگزین نتیجهٔ نصب نشود.
- [ ] دستور، نتیجه، سیستم، SKU و محدودیت‌ها در گزارش بازتولیدپذیر ثبت شده‌اند. تغییر فایل کاربر حفظ شده است.

## Evidence and rollback

شواهد در `docs/evidence/P17-DESKTOP-CODE-004C/summary.md`. خروجی‌های محلی تولیدی commit نشوند. بازگشت با revert تغییر همین کارت و حذف artifact آزمایشی از مسیر موقت قابل انجام است.

## Completion record

- Started at:
- Completed at:
- Commands and exit codes:
- Evidence paths:
- Remaining risks/blockers:
- Final status: TODO
