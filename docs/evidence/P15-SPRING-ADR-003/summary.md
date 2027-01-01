# P15-SPRING-ADR-003

Codex، ۲۰۲۷-۰۱-۰۱. مبنای Spring برابر 7cc7572 و KMP برابر 24ed2c23. [تصمیم ADR-045](../../architecture/adr/ADR-045-SPRING-TENANT-AND-DOMAIN-BOUNDARIES.md) با ساختار packageهای identity، catalog، cart، order، payment، academy، clinic و psychtest، نقطهٔ ورود ShopApplication، تنظیمات یک datasource و schema مهاجرت V1 تطبیق داده شد.

در طراحی پایلوت، هر tenant به نمونه و پایگاه جدا اختصاص داده شد. این تصمیم به مبلغ قرارداد یا SLA وابسته نیست. [مدل تجاری](../P15-SPRING-BIZ-001/summary.md) و [بازبینی موجودی](../P15-SPRING-DISC-002/summary.md) پیش‌نیاز گیت تولید باقی‌اند. هیچ تغییری در اجرای سرور یا سیاست ذخیرهٔ داده انجام نشد.

`python3 tools/check_carmilla_reference.py` با کد ۰ اجرا شد. بازبین مستقل باید مرز tenant و شش دامنه را با کد و snapshot فعلی تطبیق دهد و نتیجه، تاریخ و SHA را در کارت ADR ثبت کند. بازگشت با revert همین تصمیم و اصلاح صف انجام می‌شود.
