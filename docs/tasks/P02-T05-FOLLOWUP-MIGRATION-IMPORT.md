# P02-T05-FOLLOWUP-MIGRATION-IMPORT — پیگیری ۲۹ یافتهٔ `G10-OWNERSHIP-INDEX-MIGRATION`

- **وضعیت:** `TODO`
- **مالک / فاز:** Core Platform & Migration Owner (`P04`)
- **اندازه:** `M`
- **پیش‌نیازها:** `—` (بدون پیش‌نیاز اجرایی در صف)
- **مرجع سیاست و شواهد:** [owner-decision.md](../evidence/P02-T05-OWNER-APPROVED-215-20261226/owner-decision.md) *(شناسهٔ شواهد تصمیم مالک، نه کارت اجرایی)*
- **جدول انتقال مرجع:** [handoff-table.md](../evidence/P02-T05-HANDOFF-108-20261226/handoff-table.md)

## دامنه

- `packages/carmilla-core/inc/Admin/AdminItemOwnershipIndex.php`: `18` مورد
- `packages/carmilla-core/inc/Import/Carmilla_Importer.php`: `11` مورد
- **وضعیت فعلی:** شواهد ناکافی / بررسی امکان کش کوتاه‌مدت یا تأیید ضرورت کوئری مستقیم همراه با آزمون واقعی Docker (`test-seed-importer-002.php`).

## معیار پذیرش

- بررسی موردی هر ۲۹ شناسه با آزمون واقعی Docker، تفکیک اصلاح سورس از استثنای ضروری پیشنهادی و ثبت تصمیم مالک پیش از فعال‌سازی در گیت.
