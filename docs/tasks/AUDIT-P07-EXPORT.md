# AUDIT-P07-EXPORT — جلوگیری از اعلام موفقیت کاذب خروجی

- Status: DONE
- Size: M
- Depends on: AUDIT-P07-SCHEMA
- Scope / Acceptance: در Export_Overlay_Command و تست مرتبط شکست کوئری اصلی، خواندن متادیتا و نوشتن فایل را با پیام امن متوقف کن. خروجی قبلی حفظ و فایل موقت پاک شود. تست مثبت و خطای کنترل‌شده اجرا شود.
- Evidence: docs/evidence/AUDIT-P07-EXPORT/summary.md شامل شکست اولیه، مبنا، فرمان، آزمون و محدودیت. فقط محیط موقت با دادهٔ آزمایشی و پشتیبان پیش از تغییر. بازگشت از snapshot همان محیط یا forward fix بدون حذف داده.

## Completion record

- 2026-12-30 — [نتیجه و محدودیت ممیزی](../evidence/AUDIT-P07-EXPORT/summary.md)
- Final status: DONE
