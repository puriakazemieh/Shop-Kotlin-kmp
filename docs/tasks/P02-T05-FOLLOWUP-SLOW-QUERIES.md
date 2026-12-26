# P02-T05-FOLLOWUP-SLOW-QUERIES — پیگیری ۳۵ یافتهٔ `OTHER-META-QUERY`

- **وضعیت:** `TODO`
- **مالک / فاز:** Core/Payment/Clinic Domain Owners (`P04` / `P05`)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G8E-CLEANUP` (`DONE` — خروجی لازم: نسخهٔ پاک‌سازی‌شدهٔ `class-cb-clinic-controller.php` پیش از بررسی ۶ هشدار همان فایل)
- **مرجع سیاست و شواهد:** [owner-decision.md](../evidence/P02-T05-OWNER-APPROVED-215-20261226/owner-decision.md) *(شناسهٔ شواهد تصمیم مالک، نه کارت اجرایی)*
- **جدول انتقال مرجع:** [handoff-table.md](../evidence/P02-T05-HANDOFF-108-20261226/handoff-table.md)

## دامنه

- ۳۵ هشدار `meta_key` / `meta_value` / `meta_query` / `post__not_in` / `exclude` در:
  - پرداخت (`6`): `OutboxFulfillmentService.php` (`2`)، `PaymentPolicyRouter.php` (`4`)
  - کلینیک (`8`): `AppointmentBookingService.php` (`2`)، `class-cb-clinic-controller.php` (`6`)
  - کاتالوگ/محتوا/آکادمی/سایک/پشتیبانی/ادمین (`21`): `CatalogService.php` (`7`)، `ContentService.php` (`3`)، `class-cb-admin-content-controller.php` (`3`)، `class-cb-academy-controller.php` (`2`)، `PsychTestService.php` (`1`)، `SupportService.php` (`1`)، `class-cb-admin-controller.php` (`1`)، `class-cb-blog-controller.php` (`1`)، `class-cb-extras-controller.php` (`1`)، `class-cb-catalog-controller.php` (`1`).

## معیار پذیرش

- بررسی بهینه‌سازی/ایندکس یا کش محدود برای هر فایل در فاز مالک و راستی‌آزمایی عدم افت رفتار در آزمون‌های مرتبط.
