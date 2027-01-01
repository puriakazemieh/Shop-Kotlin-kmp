# P16-IOS-ADR-003

Codex، ۲۰۲۷-۰۱-۰۱، مبنا dc751cb7. [ADR-046](../../architecture/adr/ADR-046-IOS-LIFECYCLE-AND-NATIVE-BOUNDARIES.md) با ContentView.swift، iOSApp.swift، MainViewController.kt، دو کارخانهٔ Settings در iOS و [شواهد اجرا روی شبیه‌ساز](../P16-IOS-DISC-002/summary.md) تطبیق داده شد.

پل فعلی از SKU ثابت و apiOverride برابر nil استفاده می‌کند. route لینک عمیق به parser مشترک و PaymentEventBus می‌رسد. ذخیرهٔ token فعلاً از همان Settings عمومی iOS استفاده می‌کند. ADR هدف فنی و محدودهٔ کارت‌های اصلاح را تعیین کرده است. فایل اجرایی، حساب توسعه و رفتار پرداخت تغییر نکردند.

`python3 tools/check_carmilla_reference.py` با کد ۰ اجرا شد. بازبین iOS باید مالکیت مسیرهای lifecycle، مرز KMP/native و وضعیت ذخیرهٔ امن را بررسی کند و نتیجه، تاریخ و SHA را روی کارت ثبت کند. بازگشت با revert همین تغییر مستند و صف انجام می‌شود.
