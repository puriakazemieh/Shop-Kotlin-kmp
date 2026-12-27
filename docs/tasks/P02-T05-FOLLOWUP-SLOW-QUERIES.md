# P02-T05-FOLLOWUP-SLOW-QUERIES — پیگیری ۳۵ یافتهٔ `OTHER-META-QUERY`

- **وضعیت:** `TODO`
- **مالک / فاز:** Core/Payment/Clinic Domain Owners (`P04` / `P05`)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-FOLLOWUP-CLINIC` (برای رفع ریشه‌ای `.gitattributes` در سطح مخزن)
- **مرجع سیاست و شواهد:** [decision.md](../evidence/P02-T05-FOLLOWUP-SLOW-QUERIES-APPROVED-35-20261227/decision.md)
- **جدول انتقال مرجع:** [handoff-table.md](../evidence/P02-T05-HANDOFF-108-20261226/handoff-table.md)

## دامنه و وضعیت

- ۳۵ هشدار `meta_key` / `meta_value` / `meta_query` / `post__not_in` / `exclude` در پرداخت (`6`)، کلینیک (`8` شامل خطوط زندهٔ `262، 263، 397، 398، 443، 443` در `class-cb-clinic-controller.php`) و کاتالوگ/محتوا/آکادمی/سایک/پشتیبانی/ادمین (`21`).

## سابقهٔ اجرا (Completion record)

- **۲۰۲۶-۱۲-۲۷:** هر ۳۵ یافته با تفویض صریح مالک بررسی و در [approved-findings.json](../evidence/P02-T05-FOLLOWUP-SLOW-QUERIES-APPROVED-35-20261227/approved-findings.json) (`SHA-256: 95b51f3d402fc47d0c578ebd70ce28eb4726c60d613be45db143b39a3987af8b`) ثبت و در `check_plugin_check_baseline.cjs` قفل شدند.

## بازبینی وضعیت — ۲۷ دسامبر ۲۰۲۶

وضعیت جاری `TODO` برای بازتولیدپذیری گیت است. فایل مانیفست با `CRLF` checkout می‌شود و هش ثبت‌شده برای فایل `LF` را ندارد. تصویب استثناها در رکورد تصمیم ثبت است. [شواهد ممیزی](../evidence/P02-STATUS-AUDIT-20261227/summary.md)
