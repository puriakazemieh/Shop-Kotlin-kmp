# AUDIT-P07-SCHEMA — اصلاح ارتقای جدول دادهٔ اولیه

- Status: DONE
- Size: M
- Depends on: AUDIT-P07
- Scope / Acceptance: در SchemaRunner و آزمون‌های هسته ستون created_at و ایندکس wp_entity_id را برای نصب تازه و سایت ثبت‌شدهٔ 1.0.3 برقرار کن. اجرای تکراری، ارتقای با حفظ داده، خطای ارتقا و ادامه، و هر دو تست 020 و 022 باید پاس شوند.
- Evidence: docs/evidence/AUDIT-P07-SCHEMA/summary.md شامل شکست اولیه، مبنا، فرمان، آزمون و محدودیت. فقط محیط موقت با دادهٔ آزمایشی و پشتیبان پیش از تغییر. بازگشت از snapshot همان محیط یا forward fix بدون حذف داده.

## Completion record

- 2026-12-30 — [نتیجه و محدودیت ممیزی](../evidence/AUDIT-P07-SCHEMA/summary.md)
- Final status: DONE
