# شواهد بازبینی موردی `P02-T05-G9-REVIEW` — ۱۷ هشدار `G9-USER-INTEGRITY-DELETION`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `4e2396d385f15923a9d048854e78af4995148246`
- **فایل سورس:** `wordpress/carmilla-bridge/includes/class-cb-managed-user-deletion.php` (`Carmilla_Bridge_Managed_User_Deletion`)
- **محیط آزمون Docker دورریختنی:**
  - `WordPress`: `6.4.3` | `PHP`: `8.1.27` | `MariaDB`: `10.6.28-MariaDB-ubu2204`
  - شبکهٔ ایزوله: `carmilla-g9-net-1798264698565` (shared netns با `--network container:<db>` برای تطابق `127.0.0.1:3306` در CI)
  - پیشوند جدول: `qa_8f61c86e41be_` | `ZIP_SHA256`: `c53b37bfa7539b5820b897febe77fec4f3ee48d9165e77709e0ca9b75aa4dff8` (`PACKED=365`)
  - **پاک‌سازی:** `{"wp":0,"db":0,"net":0}` (کاملاً حذف شده)
- **گزارش ماشین‌خوان اجرای Docker:** [docker_test_report.json](docker_test_report.json)

---

## ۱. نتیجهٔ اجرای واقعی آزمون‌ها در Docker

1. **`smoke-managed-user-deletion-real-wp.php`:** **`code: 0`** — **`PASS managed user deletion WP 6.4.3 PHP 8.1.27`** (تمام ۴۱ assertion پاس شدند؛ شامل منع `delete_user` بومی فقط برای حساب مدیریت‌شده، حفظ حذف بومی برای حساب عادی، commit پس از حذف متا و کاربر، و رد حساب دارای `wp_posts` بدون نوشتن).
2. **پروب‌های هدفمند تکمیلی (`g9_probes.php`):** **`code: 0`**:
   - **`comment_dependency`:** `status="dependencies_exist"`, `user_preserved=true` → **`pass: true`**
   - **`rollback_atomicity`:** `in_tx_count=0`, `after_rollback_user=1`, `after_rollback_meta=1` → **`pass: true`**
   - **`concurrent_for_update_lock`:** دو اتصال مستقل `mysqli` — اتصال اول قفل `FOR UPDATE` گرفت (`conn1_ok=true`) و اتصال دوم با `innodb_lock_wait_timeout=1` روی `errno=1205` (`Lock wait timeout exceeded`) متوقف شد (`wait_seconds=1`) → **`pass: true`**

---

## ۲. جدول خط‌به‌خط دقیق ۱۷ هشدار (`DQ-238` .. `DQ-254`)

| شناسه | خط:ستون | قاعده | عملیات واقعی در سورس | جایگزین وردپرس / کش | شاهد تست مرتبط | نتیجه |
| :--- | :---: | :--- | :--- | :--- | :--- | :--- |
| **`DQ-238`** | `54:14` | `DirectQuery` | `START TRANSACTION` | فاقد API استاندارد در WP | `smoke-managed-user-deletion-real-wp.php` + `rollback_atomicity` | **پیشنهاد استثنای ضروری** |
| **`DQ-239`** | `57:23` | `DirectQuery` | `SELECT ID FROM wp_users WHERE ID=%d FOR UPDATE` | `get_user_by` قفل ردیف InnoDB ندارد | `concurrent_for_update_lock` (`errno=1205`) | **پیشنهاد استثنای ضروری** |
| **`DQ-240`** | `57:23` | `NoCaching` | همان `SELECT ... FOR UPDATE` | کش قفل ردیف را بی‌اثر می‌کند | `concurrent_for_update_lock` (`errno=1205`) | **پیشنهاد استثنای ضروری** |
| **`DQ-241`** | `58:98` | `DirectQuery` | `ROLLBACK` (خطای قفل کاربر) | فاقد API استاندارد در WP | `rollback_atomicity` | **پیشنهاد استثنای ضروری** |
| **`DQ-242`** | `60:45` | `DirectQuery` | `ROLLBACK` (`dependencies === null`) | فاقد API استاندارد در WP | `rollback_atomicity` | **پیشنهاد استثنای ضروری** |
| **`DQ-243`** | `61:36` | `DirectQuery` | `ROLLBACK` (`dependencies_exist`) | فاقد API استاندارد در WP | `smoke` (`posts`) + `comment_dependency` | **پیشنهاد استثنای ضروری** |
| **`DQ-244`** | `62:21` | `DirectQuery` | `$wpdb->delete(usermeta, ...)` داخل تراکنش | `delete_user_meta` تک‌کلیدی است و کنترل تراکنش واحد ندارد | `smoke` + `rollback_atomicity` | **پیشنهاد استثنای ضروری** |
| **`DQ-245`** | `63:43` | `DirectQuery` | `$wpdb->delete(users, ...)` داخل تراکنش | `wp_delete_user` قفل/تراکنش واحد با `map_meta_cap` نمی‌سازد | `smoke` + `rollback_atomicity` | **پیشنهاد استثنای ضروری** |
| **`DQ-246`** | `65:26` | `DirectQuery` | `SELECT COUNT(*) FROM wp_users WHERE ID=%d` (راستی‌آزمایی داخل تراکنش) | `get_user_by` ممکن است از object cache پاسخ کهنه بدهد | `rollback_atomicity` (`in_tx_count=0`) | **پیشنهاد استثنای ضروری** |
| **`DQ-247`** | `65:26` | `NoCaching` | همان `SELECT COUNT(*)` داخل تراکنش | خواندن تازهٔ داخل تراکنش الزامی است | `rollback_atomicity` (`in_tx_count=0`) | **پیشنهاد استثنای ضروری** |
| **`DQ-248`** | `66:156` | `DirectQuery` | `ROLLBACK` (شکست راستی‌آزمایی حذف) | فاقد API استاندارد در WP | `rollback_atomicity` | **پیشنهاد استثنای ضروری** |
| **`DQ-249`** | `67:18` | `DirectQuery` | `COMMIT` | فاقد API استاندارد در WP | `smoke` (`deleted`) | **پیشنهاد استثنای ضروری** |
| **`DQ-250`** | `71:40` | `DirectQuery` | `ROLLBACK` در بلوک `catch (Throwable)` | فاقد API استاندارد در WP | `rollback_atomicity` | **پیشنهاد استثنای ضروری** |
| **`DQ-251`** | `81:23` | `DirectQuery` | `SELECT COUNT(*) FROM wp_posts WHERE post_author=%d` | `count_user_posts` فقط پست‌های `publish` را می‌شمارد نه `draft`/همهٔ انواع | `smoke` (`draft` protected user) | **پیشنهاد استثنای ضروری** |
| **`DQ-252`** | `81:23` | `NoCaching` | همان `SELECT COUNT(*)` روی `wp_posts` | داخل قفل تراکنش، کش ممکن است نوشتن هم‌زمان را پنهان کند | `smoke` (`draft` protected user) | **پیشنهاد استثنای ضروری** |
| **`DQ-253`** | `84:26` | `DirectQuery` | `SELECT COUNT(*) FROM wp_comments WHERE user_id=%d` | `get_comments(['count'=>true])` به‌طور پیش‌فرض فقط وضعیت‌های مجاز را می‌شمارد | `comment_dependency` | **پیشنهاد استثنای ضروری** |
| **`DQ-254`** | `84:26` | `NoCaching` | همان `SELECT COUNT(*)` روی `wp_comments` | داخل قفل تراکنش، خواندن تازه الزامی است | `comment_dependency` | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی و وضعیت استثناها

- **شمار نتایج سه‌حالتی:**
  - **پیشنهاد استثنای ضروری:** **`17`** (`DQ-238` تا `DQ-254`)
  - **پیشنهاد اصلاح سورس:** **`0`**
  - **شواهد ناکافی:** **`0`**
- **وضعیت فعال‌سازی در گیت:** **هیچ استثنایی فعال نشده است.** `tools/code-quality/check_plugin_check_baseline.cjs` دست‌نخورده و همسان با `59f4b4fb` باقی مانده است.
- **وضعیت `P02-T05` و PR `#37`:** بدون تغییر (`P02-T05` باز `[ ]`، PR `#37` باز و ادغام‌نشده).
- **شرط بازبینی آینده:** بازبینی در هر تغییر منطق `Carmilla_Bridge_Managed_User_Deletion` یا جدول `wp_users`/`wp_usermeta` و سیاست حذف حساب.
