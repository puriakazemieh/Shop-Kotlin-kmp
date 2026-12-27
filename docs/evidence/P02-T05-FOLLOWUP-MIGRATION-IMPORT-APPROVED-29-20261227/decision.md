# تصمیم و بستن کارت `P02-T05-FOLLOWUP-MIGRATION-IMPORT` — ۲۹ استثنای ضروری مصوب

- **تاریخ:** ۲۷ دسامبر ۲۰۲۶
- **کامیت پایه (`origin/develop`):** `fbd9a94bbd83bcfc47fb025445101fae8552f623` (پس از مرج PR `#40`)
- **مجوز تصمیم:** تفویض صریح مالک در چت برای تعیین تکلیف استثناها.
- **مانیفست قفل‌شده با SHA-256:** [approved-findings.json](approved-findings.json) (`a234247a54b52ef5e5f9c8376bd91f6c14023fc77103d684a91c719298e21130`)
- **گزارش خام Docker:** [docker_test_report.json](docker_test_report.json) (`all_pass: true`)

## بررسی فنی و نتیجه

1. **`AdminItemOwnershipIndex.php` (`18` مورد — `DQ-220..DQ-237`):**
   - عملیات روی جدول اختصاصی `carmilla_admin_item_ownership` (`INSERT ... ON DUPLICATE KEY UPDATE`, `DELETE`, `SELECT` زنده برای `resolve_owner`, `COUNT`/`LIMIT OFFSET` و keyset pagination) و اسکن محدود `wp_usermeta` برای backfill و ترمیم خودکار مالکیت کهنه.
   - کش کردن این کوئری‌ها ریسک بازگرداندن مالکیت کهنه پس از حذف/تغییر را دارد؛ تمام کوئری‌ها با `$wpdb->prepare` پارامتری شده‌اند.
   - نتیجهٔ آزمون واقعی Docker (`WordPress 6.4.3 / PHP 8.1.27 / MariaDB 10.6`): `repairedUid=2`, `orphanUid=null`, `backfill={scannedRows:2, indexedItems:3, removedStale:1}`, `fastPageTotal=3`, `filteredTotal=2`, `afterRemove=null` → **`pass: true`**.

2. **`Carmilla_Importer.php` (`11` مورد — `DQ-177..DQ-187`):**
   - عملیات بلادرنگ روی جدول اختصاصی `carmilla_seed_objects` برای تضمین idempotency در ایمپورت (`wp_posts`, `wp_media`, `wp_options`) و rollback امن.
   - کش کردن این بررسی‌ها ریسک ایجاد رکورد تکراری یا rollback ناقص را دارد.
   - نتیجهٔ آزمون واقعی Docker: `postRegistryCountAfterDoubleImport=1`, `optValAfterImport="initial_val"`, `rollback={deleted:2, skipped_modified:0}`, `optAfterRollback=false`, `seedCountAfterRollback=0` → **`pass: true`**.

## شرط بازنگری

هرگونه تغییر در ساختار جداول `carmilla_admin_item_ownership` یا `carmilla_seed_objects`، منطق تشخیص مالکیت، یا منطق ایمپورت/rollback نیازمند بازنگری مجدد این استثناها است.
