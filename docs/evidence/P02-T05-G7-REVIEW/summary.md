# شواهد بازبینی موردی `P02-T05-G7-REVIEW` — ۲۱ هشدار `G7-PAYMENT-SCHEMA-DDL`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `bc846525c613d629825876948dafd27347092de5`
- **فایل‌های سورس (بدون هیچ اختلاف خط/ستون با `directquery_review_table.json`):**
  - `wordpress/packages/carmilla-core/inc/Payment/PaymentSchemaMigration.php` (`DQ-040`..`DQ-048` — ۹ مورد)
  - `wordpress/packages/carmilla-core/inc/Lifecycle/HostAdoptionService.php` (`DQ-188`..`DQ-193` — ۶ مورد)
  - `wordpress/packages/carmilla-core/inc/Migration/SchemaRunner.php` (`DQ-194`..`DQ-199` — ۶ مورد)
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_802eae1a2a8b_`
- **بستهٔ ZIP:** `PACKED=164` (`80` فایل `carmilla-bridge` + `84` فایل `carmilla-core`، منطبق بر قواعد `wordpress/build-bridge-zip.sh`) | **`SHA-256`:** `87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`
- **پاک‌سازی:** `{"wp":0,"db":0}` (کاملاً حذف شده)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)
- **کد خروج کلی (`RESULT_CODE`):** **`0`**

---

## ۱. نتیجهٔ تست‌های واقعی اجراشده در Docker

1. **`test-payment-schema-003.php`:** **`exitCode=0`** — **`26 passed, 0 failed`**.
   - ایجاد تمام ۷ جدول پرداخت/کیف پول، رد کلیدهای تکراری (`idempotency_key`، `(provider_id, provider_ref)`، `(intent_id, batch_id)`، `effect_key`، `ledger_key`)، بازیابی ایندکس با `forward_fix()` بدون حذف داده، رد downgrade ناسازگار، `rollback_schema()` کنترل‌شده و بوت تمیز هر سه حالت `theme`/`plugin`/`co-install`.
2. **پروب تکمیلی (`g7_probe.php` روی مسیر واقعی کلاس‌ها):** **`exitCode=0`**, **`pass=true`**:
   - **`SchemaRunner::run_migrations()` (`DQ-194`..`DQ-199`):** تزریق خطا در `1.0.3_insert_seed_beta` → `fail_status="failed"` (`alpha=1, beta=0`) → ادامه از checkpoint → `resume_success=true` (`alpha=1, beta=1`) → اجرای مجدد → `rerun_success=true` (`alpha=1, beta=1`، `version="1.0.3"`).
   - **`HostAdoptionService::compute_domain_snapshot()` (`DQ-188`..`DQ-193`):** ایجاد `cb_course` (`id=5`) + درج ۲ ردیف واقعی در `cb_bookings` → `snap1_course_count=1`، `snap1_bookings_count=1` → درج ردیف دوم → `snap2_bookings_count=2` (`fresh_read_delta_ok=true`).
   - **`PaymentSchemaMigration::export_backup_metadata()` (`DQ-042`..`DQ-045`):** `version="1.0.0"`، `outbox_count=1`، `has_all_7_counts=true`.

---

## ۲. جدول خط‌به‌خط ۲۱ هشدار (`DQ-040`..`DQ-048`، `DQ-188`..`DQ-199`)

| شناسه | فایل:خط:ستون | قاعده | عملیات واقعی در سورس | دلیل نیاز / امکان جایگزین استاندارد | شاهد assertion و نتیجه | تصمیم |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `DQ-040` | `PaymentSchemaMigration.php:198:29` | `DirectQuery` | `SHOW INDEX FROM %i WHERE Key_name = %s` در `forward_fix()` | فرادادهٔ ایندکس MariaDB؛ هیچ API استاندارد وردپرس جایگزین ندارد | `suite003`: `Forward-fix restores missing UNIQUE index without deleting existing row` | **پیشنهاد استثنای ضروری** |
| `DQ-041` | `PaymentSchemaMigration.php:198:29` | `NoCaching` | همان `SHOW INDEX` در `forward_fix()` | وضعیت ایندکس هنگام ترمیم DDL باید زنده از DB خوانده شود | `suite003`: بازیابی `uniq_effect_key` پس از `DROP INDEX` | **پیشنهاد استثنای ضروری** |
| `DQ-042` | `PaymentSchemaMigration.php:225:44` | `DirectQuery` | `SHOW TABLES LIKE %s` در `export_backup_metadata()` | بررسی وجود جداول اختصاصی پرداخت در کاتالوگ DB | `suite003` + پروب (`has_all_7_counts=true`) | **پیشنهاد استثنای ضروری** |
| `DQ-043` | `PaymentSchemaMigration.php:225:44` | `NoCaching` | همان `SHOW TABLES` پیش از rollback کنترل‌شده | بررسی تازهٔ وجود جداول برای تولید متادیتای واقعی پشتیبان | `suite003` + پروب (`has_all_7_counts=true`) | **پیشنهاد استثنای ضروری** |
| `DQ-044` | `PaymentSchemaMigration.php:226:64` | `DirectQuery` | `SELECT COUNT(*) FROM %i` در `export_backup_metadata()` | شمارش ردیف‌های جداول اختصاصی پرداخت/کیف پول | پروب (`outbox_count=1`, `has_all_7_counts=true`) | **پیشنهاد استثنای ضروری** |
| `DQ-045` | `PaymentSchemaMigration.php:226:64` | `NoCaching` | همان `SELECT COUNT(*)` پیش از rollback | شمارش لحظه‌ای پیش از عملیات مخرب بازگشت schema | پروب (`outbox_count=1`, `has_all_7_counts=true`) | **پیشنهاد استثنای ضروری** |
| `DQ-046` | `PaymentSchemaMigration.php:265:13` | `DirectQuery` | `DROP TABLE IF EXISTS %i` در `drop_tables_for_test()` | حذف جداول اختصاصی در محیط تست/rollback کنترل‌شده | `suite003` (`rollback_schema(true, $snap)` و بازسازی ۷ جدول) | **پیشنهاد استثنای ضروری** |
| `DQ-047` | `PaymentSchemaMigration.php:265:13` | `NoCaching` | همان `DROP TABLE IF EXISTS` | دستور DDL روی کش پاسخ صدق نمی‌کند | `suite003` (`Guarded rollback succeeds`) | **پیشنهاد استثنای ضروری** |
| `DQ-048` | `PaymentSchemaMigration.php:265:43` | `SchemaChange` | همان `DROP TABLE IF EXISTS` در مسیر rollback کنترل‌شده/تست | عملیات DDL فقط با `confirm_opt_in=true` و `backup_metadata` معتبر از `rollback_schema()` اجرا می‌شود | `suite003`: رد بدون پشتیبان (`BACKUP_AND_CONFIRM_REQUIRED`) و موفقیت با پشتیبان | **پیشنهاد استثنای ضروری** |
| `DQ-188` | `HostAdoptionService.php:157:21` | `DirectQuery` | `SELECT ID, post_title, post_status FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID ASC` | تهیهٔ snapshot قطعی بدون تداخل فیلترهای `WP_Query` / پلاگین‌ها در انتقال میزبان | پروب (`snap1_course_count=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-189` | `HostAdoptionService.php:157:21` | `NoCaching` | همان `SELECT` روی `wp_posts` در `compute_domain_snapshot()` | snapshot ممیزی نباید از کش object cache کهنه خوانده شود | پروب (`snap1_course_count=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-190` | `HostAdoptionService.php:170:27` | `DirectQuery` | `SHOW TABLES LIKE %s` (`cb_bookings`) | بررسی وجود جدول اختصاصی نوبت‌دهی در DB | پروب (`snap1_bookings_count=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-191` | `HostAdoptionService.php:170:27` | `NoCaching` | همان `SHOW TABLES` روی `cb_bookings` | بررسی زندهٔ ساختار DB پیش از شمارش | پروب (`snap1_bookings_count=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-192` | `HostAdoptionService.php:172:37` | `DirectQuery` | `SELECT COUNT(*) FROM %i` (`cb_bookings`) | شمارش رکوردهای جدول اختصاصی `cb_bookings` | پروب (`snap1=1`, `snap2=2`) | **پیشنهاد استثنای ضروری** |
| `DQ-193` | `HostAdoptionService.php:172:37` | `NoCaching` | همان `SELECT COUNT(*)` روی `cb_bookings` | اثبات تغییر تازه در فاصلهٔ دو snapshot | پروب (`fresh_read_delta_ok=true`: `1 -> 2`) | **پیشنهاد استثنای ضروری** |
| `DQ-194` | `SchemaRunner.php:297:34` | `DirectQuery` | `SELECT COUNT(*) FROM %i WHERE item_key = %s` (`synthetic_alpha`) | کنترل idempotency در جدول اختصاصی مهاجرت `carmilla_synthetic_test` | پروب (`alpha_after_fail=1`, `after_resume=1`, `after_rerun=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-195` | `SchemaRunner.php:297:34` | `NoCaching` | همان `SELECT COUNT(*)` در مرحلهٔ `1.0.3_insert_seed_alpha` | هنگام resume از checkpoint باید وجود واقعی ردیف در DB بدون کش بررسی شود | پروب (`alpha_after_resume=1`, `alpha_after_rerun=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-196` | `SchemaRunner.php:300:17` | `DirectQuery` | `$wpdb->insert($table, ['item_key' => 'synthetic_alpha', ...])` | درج رکورد آزمایشی مهاجرت در جدول اختصاصی | پروب (`alpha_after_fail=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-197` | `SchemaRunner.php:323:34` | `DirectQuery` | `SELECT COUNT(*) FROM %i WHERE item_key = %s` (`synthetic_beta`) | کنترل idempotency در مرحلهٔ `1.0.3_insert_seed_beta` | پروب (`beta_after_fail=0`, `after_resume=1`, `after_rerun=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-198` | `SchemaRunner.php:323:34` | `NoCaching` | همان `SELECT COUNT(*)` در مرحلهٔ `1.0.3_insert_seed_beta` | جلوگیری از درج تکراری پس از خطای میان‌راه و resume | پروب (`beta_after_resume=1`, `beta_after_rerun=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-199` | `SchemaRunner.php:326:17` | `DirectQuery` | `$wpdb->insert($table, ['item_key' => 'synthetic_beta', ...])` | درج رکورد مرحلهٔ ۳ مهاجرت پس از عبور از checkpoint | پروب (`beta_after_resume=1`, `beta_after_rerun=1`) | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی

- **پیشنهاد استثنای ضروری:** **`21` مورد** (`DQ-040`..`DQ-048` و `DQ-188`..`DQ-199`)
- **پیشنهاد اصلاح سورس:** **`0` مورد**
- **شواهد ناکافی:** **`0` مورد**
- **ملاحظهٔ شفافیت دربارهٔ `DQ-188` / `DQ-189`:** این کوئری روی جدول هستهٔ `wp_posts` اجرا می‌شود، ولی در `HostAdoptionService::compute_domain_snapshot()` برای ساخت snapshot قطعی و فارغ از فیلتر/کش در انتقال میزبان به‌کار رفته است؛ در صورت تصمیم مالک می‌توان آن را با `get_posts(['suppress_filters' => true, ...])` و ابطال کش نیز بازبینی کرد.
- **موارد دست‌نخورده:** کد تولیدی، گیت `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset`، PR `#37` و پوشهٔ ثبت‌نشدهٔ `docs/evidence/P02-T05-DIRECTQUERY-REVIEW-20261226/` تغییر نکردند.
