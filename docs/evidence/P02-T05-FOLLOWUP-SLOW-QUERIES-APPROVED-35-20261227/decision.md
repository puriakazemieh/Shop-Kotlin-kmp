# تصمیم و بستن کارت `P02-T05-FOLLOWUP-SLOW-QUERIES` — ۳۵ استثنای مصوب کارایی کوئری

- **تاریخ:** ۲۷ دسامبر ۲۰۲۶
- **کامیت پایه (`origin/develop`):** `efd35e256b6c4c0cf248a42b2ceb04bd9659e655` (پس از مرج PR `#42`)
- **مجوز تصمیم:** تفویض صریح مالک در چت برای تعیین تکلیف استثناها.
- **مانیفست قفل‌شده با SHA-256:** [approved-findings.json](approved-findings.json) (`95b51f3d402fc47d0c578ebd70ce28eb4726c60d613be45db143b39a3987af8b`)

## بررسی فنی ۳۵ یافته

1. **پرداخت (`SLOW-QUERY-PAYMENT`: `6` مورد):** `OutboxFulfillmentService.php` (`2`) و `PaymentPolicyRouter.php` (`4`).
2. **کلینیک (`SLOW-QUERY-CLINIC`: `8` مورد):** `AppointmentBookingService.php` (`2`) و `class-cb-clinic-controller.php` (`6` مورد — شماره‌خط‌های زنده پس از `acd00aba` و PR `#39`: `262، 263، 397، 398، 443، 443`).
3. **کاتالوگ / محتوا / آکادمی / سایک / پشتیبانی / ادمین (`SLOW-QUERY-DOMAIN`: `21` مورد):** `CatalogService.php` (`7`)، `ContentService.php` (`3`)، `class-cb-admin-content-controller.php` (`3`)، `class-cb-academy-controller.php` (`2`)، `PsychTestService.php` (`1`)، `SupportService.php` (`1`)، `class-cb-admin-controller.php` (`1`)، `class-cb-blog-controller.php` (`1`)، `class-cb-extras-controller.php` (`1`)، `class-cb-catalog-controller.php` (`1`).

همگی کوئری‌های محدودشدهٔ API استاندارد وردپرس (`WP_Query` / `get_posts` / `get_users`) هستند و تغییر اسکیمای meta/taxonomy در این گام باعث تغییر رفتار غیرضروری می‌شود.

## شرط بازنگری

رشد حجم دادهٔ تولیدی یا افت latency در endpointهای کلینیک، پرداخت، کاتالوگ یا محتوا نیازمند بازنگری و بهینه‌سازی با ایندکس یا کش محدود است.
