# P11-ANDROID-CODE-009B — نوع کالای ووکامرس برای سیاست پرداخت اندروید

- Status: DONE
- Depends on: P11-ANDROID-CODE-009
- Blocks: P11-OBSERVABILITY-CODE-010
- Size: S
- Owner: AI

با مجوز خرد کردن خودکار کار، بخش سمت وردپرس از مسیر کلاینت جدا شد. فقط CartOrderService.php در wordpress/packages/carmilla-core/inc/Commerce و تست مربوط در tests همین بسته و شواهد و صف مجازند. به خروجی سطر سبد itemKind اختیاری اضافه شود. تشخیص سمت سرور از کالای واقعی و والد باشد. کالای مجازی یا قابل دانلود به‌اشتباه فیزیکی نشود. برچسب زندهٔ عادی گواه معافیت نیست. داده ورودی مشتری مرجع نیست. قیمت، مجوز و پرداخت تغییر نکند.

- [x] سناریوهای فیزیکی، مجازی، دانلودی، والد و برچسب ناشناخته خودکار آزموده شوند.
- [x] پاسخ واقعی HTTP سبد با حساب مصنوعی ووکامرس و lint PHP در docs/evidence/P11-ANDROID-CODE-009B ثبت شود.

## Completion record

- ۲۰۲۶/۱۲/۳۰ · Codex · [تغییرات، آزمون، محدودیت و بازگشت](../evidence/P11-ANDROID-CODE-009B/summary.md)
- Final status: DONE
