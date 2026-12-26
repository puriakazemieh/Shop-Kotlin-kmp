# شواهد آزمون واقعی هم‌زمانی و ۴ شاخهٔ `ROLLBACK` — `P02-T05-G9-OPEN6`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `8e8659f5a3aee51eafd2830bf4ae042b10c2f271`
- **فایل سورس:** `wordpress/carmilla-bridge/includes/class-cb-managed-user-deletion.php` (`Carmilla_Bridge_Managed_User_Deletion::delete()`)
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_79f72610b975_` | `ZIP_SHA256`: `7230c419e903773a4f5a612f3693890c36a705b16e1dc30c20b92dfb15efd7f6` (`PACKED=365`)
- **پاک‌سازی:** `{"wp":0,"db":0}` (کاملاً حذف شده)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)
- **کد خروج کلی (`RESULT_CODE`):** **`0`** (`all_pass: true`)

---

## ۱. نتیجهٔ آزمون هم‌زمانی دوپردازشی روی مسیر واقعی `$svc->delete()` (`DQ-239`, `DQ-240`)

- `w1_locked_before_w2_started`: **`true`** (هماهنگی با فایل پرچم پس از اتمام `SELECT ... FOR UPDATE` در `worker1` و پیش از `COMMIT`)
- `distinct_conn_ids`: **`true`** (`worker1` `conn_id=9` در برابر `worker2` `conn_id=11`)
- **`worker1`:** `status="deleted"` | `elapsed_ms=1317` | `commits=1` | `rollbacks=0`
- **`worker2`:** `status="unavailable"` | `elapsed_ms=1009` | `commits=0` | `rollbacks=1` (مسدودشده توسط قفل InnoDB تا `innodb_lock_wait_timeout=1`)
- **وضعیت نهایی DB:** `after_user_count=0` | `after_meta_count=0` (بدون حذف تکراری یا اثر ناقص)

---

## ۲. نتیجهٔ آزمون ایزولهٔ هر ۴ شاخهٔ `ROLLBACK` داخل `$svc->delete()`

| شناسه | خط:ستون | شاخهٔ واقعی | وضعیت برگشتی | `fault_injected_hit` | `ROLLBACK` / `COMMIT` | قبل → بعد (`user` / `meta`) | تصمیم |
| :--- | :---: | :--- | :---: | :---: | :---: | :---: | :--- |
| **`DQ-239`** | `57:23` | `SELECT ID ... FOR UPDATE` (`DirectQuery`) | `worker1=deleted` / `worker2=unavailable` | N/A (قفل واقعی MariaDB) | `0/1` و `1/0` | `after=0 / 0` | **پیشنهاد استثنای ضروری** |
| **`DQ-240`** | `57:23` | `SELECT ID ... FOR UPDATE` (`NoCaching`) | `worker1=deleted` / `worker2=unavailable` | N/A (خواندن تازه زیر قفل) | `0/1` و `1/0` | `after=0 / 0` | **پیشنهاد استثنای ضروری** |
| **`DQ-241`** | `58:98` | `ROLLBACK` (خطای قفل واقعی `1205`) | `unavailable` | N/A (timeout واقعی InnoDB) | `1 / 0` | حفظ‌شده | **پیشنهاد استثنای ضروری** |
| **`DQ-242`** | `60:45` | `ROLLBACK` (`$dependencies === null`) | `unavailable` | **`true`** (پس از `START TRANSACTION`) | `1 / 0` | `1→1` / `1→1` | **پیشنهاد استثنای ضروری** |
| **`DQ-248`** | `66:156` | `ROLLBACK` (شکست راستی‌آزمایی حذف) | `unavailable` | **`true`** (پس از حذف واقعی داخل تراکنش) | `1 / 0` | `1→1` / `1→1` | **پیشنهاد استثنای ضروری** |
| **`DQ-250`** | `71:40` | `ROLLBACK` (`catch (Throwable)`) | `unavailable` | **`true`** (پرتاب استثنا روی حذف کاربر پس از حذف `usermeta`) | `1 / 0` | `1→1` / `1→1` | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی

- **پیشنهاد استثنای ضروری (تکمیل ۶ مورد باز G9):** **`6` مورد** (`DQ-239`, `DQ-240`, `DQ-241`, `DQ-242`, `DQ-248`, `DQ-250`)
- **پیشنهاد اصلاح سورس:** **`0`** | **شواهد ناکافی:** **`0`**
- **مجموع کل G9 (همراه ۱۱ مورد قبلی در `decision.md`):** هر ۱۷ مورد (`DQ-238`..`DQ-254`) اکنون دارای شاهد واقعی از مسیر `$svc->delete()` هستند.
- **موارد دست‌نخورده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک `P02-T05`، کارت `P02-T05-G9-REVIEW`، `decision.md` قبلی، `ruleset` و PR `#37` تغییر نکردند.
