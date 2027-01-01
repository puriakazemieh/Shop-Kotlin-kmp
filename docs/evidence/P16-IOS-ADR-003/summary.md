# P16-IOS-ADR-003

Codex، ۲۰۲۷-۰۱-۰۱، مبنا dc751cb7. [ADR-046](../../architecture/adr/ADR-046-IOS-LIFECYCLE-AND-NATIVE-BOUNDARIES.md) با ContentView.swift، iOSApp.swift، MainViewController.kt، دو کارخانهٔ Settings در iOS و [شواهد اجرا روی شبیه‌ساز](../P16-IOS-DISC-002/summary.md) تطبیق داده شد.

پل فعلی از SKU ثابت و apiOverride برابر nil استفاده می‌کند. route لینک عمیق به parser مشترک و PaymentEventBus می‌رسد. ذخیرهٔ token فعلاً از همان Settings عمومی iOS استفاده می‌کند. ADR هدف فنی و محدودهٔ کارت‌های اصلاح را تعیین کرده است. فایل اجرایی، حساب توسعه و رفتار پرداخت تغییر نکردند.

`python3 tools/check_carmilla_reference.py` با کد ۰ اجرا شد. بازبین iOS باید مالکیت مسیرهای lifecycle، مرز KMP/native و وضعیت ذخیرهٔ امن را بررسی کند و نتیجه، تاریخ و SHA را روی کارت ثبت کند. بازگشت با revert همین تغییر مستند و صف انجام می‌شود.

<a id="review-20270101"></a>

## بازبینی ۲۰۲۷/۰۱/۰۱

**نتیجهٔ فنی PASS برای مرز shared/native.** مبنای `b1b6825e`. ساخت Scene و دریافت URL در SwiftUI، ایجاد ComposeViewController و یک‌بار bootstrap در `MainViewController.kt` و عبور پرداخت از parser و event bus مشترک با ADR تطبیق یافتند. پشتیبانی Keychain، پیکربندی مستقل SKU و refresh چرخهٔ foreground از تصمیم هدف‌اند. در نسخهٔ بررسی‌شده پل Swift، SKU ثابت و تنظیم مشترک iOS به NSUserDefaults متکی‌اند. آزمون دستگاه و بازبینی Keychain در کارهای بعدی باقی‌اند.

[نسخهٔ Debug روی شبیه‌ساز](../P16-IOS-DISC-002/summary.md#review-20270101) اجرا شد و وضعیت امن دیده شد. استقرار یا تغییر lifecycle انجام نشد. تصویب تجاری مشخص‌شده برای 003 همچنان به حساب سازمانی، مسئول امضا، ظرفیت دستگاه‌های آزمون و پذیرش `P16-IOS-BIZ-001` وابسته است. بازگشت با revert مستند است.
