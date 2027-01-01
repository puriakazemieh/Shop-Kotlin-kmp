# P14-CLINIC-CODE-033A — جداسازی مجوزهای کلینیک در وردپرس

- Status: DONE
- Priority/Risk/Size: P0/HIGH / M
- Owner: BOTH
- Depends on: P14-CLINIC-SEC-004, P04-ENTITLEMENT-DATA-039
- Blocks: P14-CLINIC-CODE-033B

زیرکار فنی [۰۳۳](P14-CLINIC-CODE-033.md) با قرارداد محصولات مستقل و ADR 006 و 043. آزمون تطبیق نهایی در کارت مادر است. فقط داده مصنوعی. بدون انتشار، تغییر داده واقعی، حذف تاریخچه، تغییر شناسه منتشرشده یا ارتقای وابستگی.

## Allowed files/directories
wordpress/packages/carmilla-core، هر دو محصول، wordpress/build-*-zip.sh، آزمون‌ها و docs/contracts و ADR 043، همین کارت و صف و شواهد.

## Acceptance Criteria
- [x] فروش مستقل معرفی، جلسه و پرونده با نام‌های قدیمی سازگار باشد. رزرو صرف به مسیرهای خصوصی و آزمون دسترسی ندهد. شاخص‌های بسته و مجوز و تنظیمات در هر دو ZIP بررسی شوند.
- [x] آزمون منفی پیش از تغییر، آزمون رفتاری پس از تغییر و فرمان‌ها در docs/evidence/P14-CLINIC-CODE-033A/summary.md ثبت شود.

برای 033A آزمون‌های کاتالوگ 039 و resolver 040 و نصب ZIP روی سه میزبان، برای 033B آزمون JVM قابلیت‌ها و ناوبری و داده، ساخت JS و JVM و آزمون منفی لازم است. بررسی نصب مشتری و مجوز انتشار از این دو زیرکار نتیجه نمی‌شود. بازگشت با نسخه سازگار پیشین و قابلیت حساس خاموش انجام شود.

## Completion record

- ۲۰۲۶/۱۲/۳۱ · Codex · [تغییرات، آزمون، محدودیت و بازگشت](../evidence/P14-CLINIC-CODE-033A/summary.md)
- Final status: DONE
