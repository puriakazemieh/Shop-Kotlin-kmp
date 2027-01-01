# P17-DESKTOP-CODE-004B — جداسازی نشست و دادهٔ خصوصی Desktop

- Status: DONE
- Phase/Area/Type: P17 / DESKTOP / CODE
- Priority/Risk/Size: P0/HIGH / M
- Owner: AI
- Completion authority: AI
- Parent: [P17-DESKTOP-CODE-004](P17-DESKTOP-CODE-004.md)
- Depends on: P17-DESKTOP-CODE-004A

## Scope

spec مخصوص Desktop، namespace بر اساس tenant و backend معتبر و اعتبار credential/cache در شروع مجدد و تغییر کنترل‌شدهٔ مقصد. ورود و نشست با دادهٔ ساختگی و سرویس آزمایشی.

دامنهٔ فایل‌ها: composeApp/**، core/** در مسیر نشست و پیکربندی، docs/** برای صف و شواهد. [قرارداد محصولات](../INDEPENDENT_PRODUCTS_SPEC_FA.md)، [ADR-006](../architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md) و RTK اعمال می‌شوند. از secret، دادهٔ واقعی، انتشار و تغییر Production استفاده نشود.

## Acceptance Criteria

- [x] پذیرش با دو tenant و هر دو نوع backend روی JVM واقعی. fixture نباید اعتبار نشست یا cache پروژهٔ دیگر را نشان دهد. محدودیت‌های خزانهٔ بومی و امضا در کارت‌های اختصاصی خود باقی‌اند.
- [x] دستور، نتیجه، سیستم، SKU و محدودیت‌ها در گزارش بازتولیدپذیر ثبت شده‌اند. تغییر فایل کاربر حفظ شده است.

## Evidence and rollback

شواهد در `docs/evidence/P17-DESKTOP-CODE-004B/summary.md`. خروجی‌های محلی تولیدی commit نشوند. بازگشت با revert تغییر همین کارت و حذف artifact آزمایشی از مسیر موقت قابل انجام است.

## Completion record

- Started at: 2027-01-01
- Completed at: 2027-01-01
- Commands and exit codes: آزمون HTTP متمرکز، ۵۸ آزمون JVM، کامپایل Android و JS (۰).
- Evidence paths: [summary](../evidence/P17-DESKTOP-CODE-004B/summary.md)
- Remaining risks/blockers: آزمایش میزبان‌های واقعی و نصب در C؛ خزانه و امضا در کارت‌های اختصاصی.
- Final status: DONE
