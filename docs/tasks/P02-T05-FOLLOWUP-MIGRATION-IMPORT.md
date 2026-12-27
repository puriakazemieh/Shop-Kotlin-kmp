# P02-T05-FOLLOWUP-MIGRATION-IMPORT — پیگیری ۲۹ یافتهٔ `G10-OWNERSHIP-INDEX-MIGRATION`

- **وضعیت:** `DONE`
- **مالک / فاز:** Core Platform & Migration Owner (`P04`)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-FOLLOWUP-CLINIC` (برای رفع ریشه‌ای `.gitattributes` در سطح مخزن)
- **مرجع سیاست و شواهد:** [decision.md](../evidence/P02-T05-FOLLOWUP-MIGRATION-IMPORT-APPROVED-29-20261227/decision.md) و [docker_test_report.json](../evidence/P02-T05-FOLLOWUP-MIGRATION-IMPORT-APPROVED-29-20261227/docker_test_report.json)
- **جدول انتقال مرجع:** [handoff-table.md](../evidence/P02-T05-HANDOFF-108-20261226/handoff-table.md)

## دامنه و وضعیت

- `packages/carmilla-core/inc/Admin/AdminItemOwnershipIndex.php`: `18` مورد (`DQ-220..DQ-237`) — استثنای ضروری جدول اختصاصی `carmilla_admin_item_ownership` / اسکن محدود `wp_usermeta`، تأییدشده در Docker (`all_pass: true`).
- `packages/carmilla-core/inc/Import/Carmilla_Importer.php`: `11` مورد (`DQ-177..DQ-187`) — استثنای ضروری جدول اختصاصی `carmilla_seed_objects` برای ایمپورت idempotent و rollback امن، تأییدشده در Docker (`all_pass: true`).

## سابقهٔ اجرا (Completion record)

- **۲۰۲۶-۱۲-۲۷:** هر ۲۹ یافته با آزمون واقعی Docker (`WordPress 6.4.3 / PHP 8.1.27 / MariaDB 10.6`، `all_pass: true`) بررسی و با تفویض صریح مالک در [approved-findings.json](../evidence/P02-T05-FOLLOWUP-MIGRATION-IMPORT-APPROVED-29-20261227/approved-findings.json) (`SHA-256: a234247a54b52ef5e5f9c8376bd91f6c14023fc77103d684a91c719298e21130`) ثبت و در `check_plugin_check_baseline.cjs` قفل شدند.

## بازبینی وضعیت — ۲۷ دسامبر ۲۰۲۶

- وضعیت جاری: `DONE`. روی کامیت `5b6d21a5` تحت `core.autocrlf=true`، مانیفست ۲۹ موردی با `i/lf w/lf attr/text eol=lf` و هش دقیق `a234247a54b52ef5e5f9c8376bd91f6c14023fc77103d684a91c719298e21130` تأیید شد و `node tools/code-quality/test_plugin_check_baseline.cjs` با خروج `0` (**۱۹/۱۹ پاس**) اجرا گردید.
- شواهد: [summary.md](../evidence/P02-T05-FOLLOWUP-MIGRATION-IMPORT/summary.md)
