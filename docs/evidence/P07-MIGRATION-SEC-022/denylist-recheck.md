# بازآزمایی denylist روی خروجی Overlay

روی ZIPهای `a7876ad1` و نصب یک‌بارمصرف WordPress `6.4.3`، WooCommerce `8.9.3`، PHP `8.1.27` و MariaDB `10.6.28` در حالت co-install، `test-migration-denylist-022.php` دوباره اجرا شد. schema عادی سایت `created_at` را داشت و خروجی با دادهٔ مصنوعی ساخته و بررسی شد.

هشت بررسی پاس شدند. کنترل allow/deny برای نوع محتوا و meta، حذف سفارش و دادهٔ سلامت از خروجی و حفظ صفحه و کلید meta مجاز در محتوای رمزگشایی‌شده ثبت شدند. فهرست پیش‌فرض رمز عبور کاربر، token، billing، payment و secret را رد کرد. حذف metaهای حساس از صفحهٔ نمونه هم در خود خروجی بررسی شد. گزارش فقط نتیجهٔ assert را نگه می‌دارد. [خروجی suite](denylist.txt)

```powershell
node docs/evidence/P04-WPPLUGIN-CODE-003/verify-import-regressions.cjs .artifacts/P07-SEED-DATA-003
```

فرمان از ریشهٔ مخزن exit `0` داشت. این بازآزمایی بستهٔ فعلی را پذیرفت و به تغییر سورس نیاز نداشت. ماتریس جداگانهٔ مهاجرت و رأی گیت انتشار در کارت‌های بعدی باقی می‌مانند.
