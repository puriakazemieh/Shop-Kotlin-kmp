# شواهد بازبینی موردی `P02-T05-G8B-CANCEL` — ۱۰ هشدار `DQ-210` تا `DQ-219` (مسیر لغو رزرو)

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `001f28758935545002c8fbff0a2769ca66e7d2ee`
- **فایل سورس:** `wordpress/packages/carmilla-core/inc/Clinic/AppointmentBookingService.php` (`AppointmentBookingService::cancel()`, خطوط `232` تا `280`)
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_fcd05dd5397b_`
- **بستهٔ ZIP:** `PACKED=164` (`SHA-256`: `87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`)
- **پاک‌سازی محیط:** `{"wp":0,"db":0}` (کاملاً حذف شده)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)
- **کد خروج کلی:** **`0`** (`all_pass: true`)

---

## ۱. نتایج ۵ سناریوی واقعی اجراشده در Docker روی `AppointmentBookingService::cancel()`

| سناریو | تزریق خطا | `COMMIT` / `ROLLBACK` | پاسخ واقعی | قبل (`status` / `lock`) | بعد (`status` / `lock`) | نتیجه |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **`engine_unreadable`** | **`true`** | پیش از تراکنش | `503 CANCELLATION_UNAVAILABLE` | `PENDING` / `1` | `PENDING` / `1` | **`PASS`** |
| **`engine_unsupported`** | **`true`** | پیش از تراکنش | `503 CANCELLATION_UNAVAILABLE` | `PENDING` / `1` | `PENDING` / `1` | **`PASS`** |
| **`rollback_slot_release_failure`** | **`true`** | **`rollback_seen=true`** | `503 CANCELLATION_UNAVAILABLE` | `PENDING` / `1` | **`PENDING` / `1`** | **`PASS`** |
| **`healthy_cancel`** | `false` | **`commit_seen=true`** | `true` | `PENDING` / `1` | **`CANCELLED` / `0`** | **`PASS`** |
| **`repeat_cancel_idempotent`** | `false` | بدون تغییر مجدد | `true` | `CANCELLED` / `0` | **`CANCELLED` / `0`** | **`PASS`** |

---

## ۲. جدول خط‌به‌خط ۱۰ هشدار (`DQ-210` .. `DQ-219`)

| شناسه | خط:ستون | قاعده | عبارت واقعی در سورس | دلیل فنی (`DirectQuery` / `NoCaching` جدا) | assertion و نتیجه | پیوند شاهد | تصمیم |
| :--- | :---: | :--- | :--- | :--- | :--- | :--- | :--- |
| `DQ-210` | `232:20` | `DirectQuery` | `SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES ...` | فرادادهٔ موتور MariaDB پیش از تراکنش؛ هیچ API استاندارد وردپرس جایگزین ندارد | `engine_unreadable` و `engine_unsupported` → `503` | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-211` | `232:20` | `NoCaching` | همان `SELECT TABLE_NAME,ENGINE` | وضعیت InnoDB جداول درگاه لغو باید زنده از DB خوانده شود | `engine_unsupported` (`MyISAM`) → `503` | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-212` | `245:14` | `DirectQuery` | `$wpdb->query('START TRANSACTION')` | آغاز تراکنش اتمیک لغو رزرو و آزادسازی اسلات | `healthy_cancel` + `rollback_slot_release_failure` | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-213` | `251:21` | `DirectQuery` | `SELECT id,appointment_id FROM %i WHERE therapist_id=%d AND slot_time=%s FOR UPDATE` | قفل ردیفی روی جدول اختصاصی `cb_bookings` | `healthy_cancel` (`lock: 1->0`) + `repeat_cancel_idempotent` (`lock: 0->0`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-214` | `251:21` | `NoCaching` | همان `SELECT ... FOR UPDATE` روی `cb_bookings` | قفل و مالکیت اسلات نباید از کش خوانده شود | `healthy_cancel` + `repeat_cancel_idempotent` | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-215` | `259:23` | `DirectQuery` | `SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='cb_status' ... FOR UPDATE` | خواندن قفل‌شدهٔ وضعیت برای کنترل اتمیک لغو/تکرار | `healthy_cancel` (`PENDING->CANCELLED`) + `repeat_cancel_idempotent` | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-216` | `259:23` | `NoCaching` | همان `SELECT meta_value ... FOR UPDATE` | وضعیت لغو زیر قفل باید تازه از DB خوانده شود تا از خطای race/کش کهنه جلوگیری شود | `rollback_slot_release_failure` (`status=PENDING`) + `repeat_cancel_idempotent` | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-217` | `269:27` | `DirectQuery` | `$wpdb->delete($table, ['id' => (int) $lock['id']], ['%d'])` | آزادسازی قفل اسلات در جدول اختصاصی `cb_bookings` داخل تراکنش | `healthy_cancel` (`lock: 1->0`) + `rollback_slot_release_failure` (`lock: 1->1`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-218` | `272:18` | `DirectQuery` | `$wpdb->query('COMMIT')` | نهایی‌سازی اتمیک تغییر وضعیت و حذف قفل اسلات | `healthy_cancel` (`commit_seen=true`, `CANCELLED/0`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| `DQ-219` | `280:13` | `DirectQuery` | `$wpdb->query('ROLLBACK')` | بازگشت کامل تراکنش در صورت شکست حذف قفل یا خطای میانی | `rollback_slot_release_failure` (`rollback_seen=true`, `PENDING/1`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی
- **پیشنهاد استثنای ضروری:** **`10` مورد** (`DQ-210` تا `DQ-219`)
- **پیشنهاد اصلاح سورس:** **`0`** | **شواهد ناکافی:** **`0`**
- **ملاحظهٔ محدودیت:** هم‌زمانی دوپردازشی روی `cancel()` در این نوبت اجرا نشد و رفتار `FOR UPDATE` از مسیر تک‌رشته + `ROLLBACK` واقعی آزموده شد.
- **موارد دست‌نخورده:** کد تولیدی، گیت `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset` و PR `#37`.
