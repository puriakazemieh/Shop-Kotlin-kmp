# P14-CLINIC-CODE-033B — تفکیک مجوز کلینیک در کلاینت

- Status: DONE
- Priority/Risk/Size: P0/HIGH / M
- Owner: BOTH
- Depends on: P14-CLINIC-CODE-033A
- Blocks: P14-CLINIC-CODE-033

زیرکار فنی [۰۳۳](P14-CLINIC-CODE-033.md) با قرارداد محصولات مستقل و ADR 006 و 043. آزمون تطبیق نهایی در کارت مادر است. فقط داده مصنوعی. بدون انتشار، تغییر داده واقعی، حذف تاریخچه، تغییر شناسه منتشرشده یا ارتقای وابستگی.

## Allowed files/directories
core/config/capabilities، core/data فقط مخزن کلینیک و آزمون، core/navigation، feature/clinic و سیم‌کشی مرتبط composeApp، نگاشت مسیر در core/network/HttpClientFactory و نمایش ورودی در feature/main/MainGraphScreen، همین کارت و صف و شواهد.

## Acceptance Criteria
- [x] کلاینت سقف ساخت و مجوز دریافتی را رعایت کند. رزرو به تنهایی یادداشت، پرونده، جلسه و پیام فعال نکند. حالت‌های مجاز و غیرفعال و نام قدیمی در تست پوشش داده شوند.
- [x] آزمون منفی پیش از تغییر، آزمون رفتاری پس از تغییر و فرمان‌ها در docs/evidence/P14-CLINIC-CODE-033B/summary.md ثبت شود.

برای 033A آزمون‌های کاتالوگ 039 و resolver 040 و نصب ZIP روی سه میزبان، برای 033B آزمون JVM قابلیت‌ها و ناوبری و داده، ساخت JS و JVM و آزمون منفی لازم است. بررسی نصب مشتری و مجوز انتشار از این دو زیرکار نتیجه نمی‌شود. بازگشت با نسخه سازگار پیشین و قابلیت حساس خاموش انجام شود.

## Completion record

- ۲۰۲۶/۱۲/۳۱ · Codex · [تغییرات، آزمون، محدودیت و بازگشت](../evidence/P14-CLINIC-CODE-033B/summary.md)
- Final status: DONE
