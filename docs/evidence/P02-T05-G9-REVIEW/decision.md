# تصمیم موردی بازبینی خام `G9-USER-INTEGRITY-DELETION` (`DQ-238` .. `DQ-254`)

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **مرجع سورس و گزارش اجرا:** `HEAD = 4e2396d385f15923a9d048854e78af4995148246` | [docker_test_report.json](docker_test_report.json) | [summary.md](summary.md)
- **هش ZIP آزموده‌شده:** `c53b37bfa7539b5820b897febe77fec4f3ee48d9165e77709e0ca9b75aa4dff8` (`PACKED=365`)
- **محدودیت صریح:** این سند فقط تصمیم مستند است. هیچ استثنایی در `tools/code-quality/check_plugin_check_baseline.cjs` فعال نشده، کارت تکمیل‌شدهٔ `P02-T05-G9-REVIEW` ویرایش نشده و وضعیت `P02-T05` همچنان باز (`[ ]`) است.

---

## ۱. نتیجهٔ تفکیک‌شده (سخت‌گیرانه بر اساس شاهد واقعی)

- **پذیرفته برای پیشنهاد سیاست:** **`11` مورد** — `DQ-238`، `DQ-243`، `DQ-244`، `DQ-245`، `DQ-246`، `DQ-247`، `DQ-249`، `DQ-251`، `DQ-252`، `DQ-253`، `DQ-254`
- **پیشنهاد اصلاح سورس:** **`0` مورد**
- **شواهد ناکافی:** **`6` مورد** — `DQ-239`، `DQ-240`، `DQ-241`، `DQ-242`، `DQ-248`، `DQ-250`

### علت «شواهد ناکافی» برای ۶ مورد بالا
- **`DQ-239` و `DQ-240`** (خط `57` — `SELECT ID FROM wp_users WHERE ID=%d FOR UPDATE`): پروب `concurrent_for_update_lock` فقط اجرای هم‌زمان دو عبارت SQL مستقل `SELECT ... FOR UPDATE` روی `mysqli` را نشان داد (`errno=1205`) و **دو فراخوانی هم‌زمان مسیر واقعی `$svc->delete()`** را آزمایش نکرد.
- **`DQ-241`، `DQ-242`، `DQ-248` و `DQ-250`** (خطوط `58`، `60`، `66`، `71` — شاخه‌های `ROLLBACK` در خطای قفل، `dependencies === null`، شکست راستی‌آزمایی حذف و `catch (Throwable)`): پروب `rollback_atomicity` فقط رفتار `ROLLBACK` مستقیم در MariaDB را تأیید کرد و **تزریق خطا در همان شاخه‌های `$svc->delete()`** را اجرا نکرد.

---

## ۲. جدول تصمیم تک‌تک ۱۷ ردیف

| شناسه | خط:ستون | قاعده | مسیر آزموده‌شده | شاهد خام / assertion | تصمیم | شرط بازبینی |
| :--- | :---: | :--- | :--- | :--- | :---: | :--- |
| `DQ-238` | `54:14` | `DirectQuery` | مسیر واقعی `$svc->delete()` | `smoke`: `managed deletion commits only after metadata and account are removed` + `comment_dependency` | **پذیرفته برای پیشنهاد سیاست** | تغییر منطق تراکنش حذف |
| `DQ-239` | `57:23` | `DirectQuery` | پروب SQL مستقل (نه `$svc->delete()`) | `concurrent_for_update_lock`: `conn2_errno=1205` | **شواهد ناکافی** | اجرای ۲ پردازش هم‌زمان `$svc->delete()` |
| `DQ-240` | `57:23` | `NoCaching` | پروب SQL مستقل (نه `$svc->delete()`) | `concurrent_for_update_lock`: `conn2_errno=1205` | **شواهد ناکافی** | اجرای ۲ پردازش هم‌زمان `$svc->delete()` |
| `DQ-241` | `58:98` | `DirectQuery` | پروب SQL مستقل | `rollback_atomicity` (بدون تزریق خطا در خط ۵۸) | **شواهد ناکافی** | تزریق خطای قفل در `$svc->delete()` |
| `DQ-242` | `60:45` | `DirectQuery` | پروب SQL مستقل | `rollback_atomicity` (بدون تزریق `dependencies===null`) | **شواهد ناکافی** | تزریق خطای `has_dependencies` |
| `DQ-243` | `61:36` | `DirectQuery` | مسیر واقعی `$svc->delete()` | `smoke` (`draft` post) + `comment_dependency` (`user_preserved=true`) | **پذیرفته برای پیشنهاد سیاست** | تغییر سیاست وابستگی حذف |
| `DQ-244` | `62:21` | `DirectQuery` | مسیر واقعی `$svc->delete()` | `smoke`: حذف `usermeta` داخل تراکنش پیش از `COMMIT` | **پذیرفته برای پیشنهاد سیاست** | تغییر ساختار `usermeta` |
| `DQ-245` | `63:43` | `DirectQuery` | مسیر واقعی `$svc->delete()` | `smoke`: حذف `users` داخل تراکنش و `!get_user_by('id', $managed)` | **پذیرفته برای پیشنهاد سیاست** | تغییر سیاست حذف کاربر |
| `DQ-246` | `65:26` | `DirectQuery` | مسیر واقعی `$svc->delete()` | `smoke`: `deleted` + `rollback_atomicity` (`in_tx_count=0`) | **پذیرفته برای پیشنهاد سیاست** | تغییر راستی‌آزمایی پیش از `COMMIT` |
| `DQ-247` | `65:26` | `NoCaching` | مسیر واقعی `$svc->delete()` | خواندن تازهٔ داخل تراکنش الزامی برای جلوگیری از cache کهنه | **پذیرفته برای پیشنهاد سیاست** | تغییر راستی‌آزمایی پیش از `COMMIT` |
| `DQ-248` | `66:156` | `DirectQuery` | پروب SQL مستقل | `rollback_atomicity` (بدون تزریق شکست خط ۶۶) | **شواهد ناکافی** | تزریق شکست راستی‌آزمایی حذف |
| `DQ-249` | `67:18` | `DirectQuery` | مسیر واقعی `$svc->delete()` | `smoke`: `deleted` پس از `COMMIT` | **پذیرفته برای پیشنهاد سیاست** | تغییر منطق تراکنش حذف |
| `DQ-250` | `71:40` | `DirectQuery` | پروب SQL مستقل | `rollback_atomicity` (بدون پرتاب `Throwable` در خط ۷۱) | **شواهد ناکافی** | تزریق `Throwable` در `$svc->delete()` |
| `DQ-251` | `81:23` | `DirectQuery` | مسیر واقعی `$svc->delete()` | `smoke`: پست `draft` → `dependencies_exist` (`count_user_posts` فقط `publish` می‌شمارد) | **پذیرفته برای پیشنهاد سیاست** | تغییر معیار وابستگی محتوا |
| `DQ-252` | `81:23` | `NoCaching` | مسیر واقعی `$svc->delete()` | `smoke`: پست `draft` → خواندن تازه داخل تراکنش | **پذیرفته برای پیشنهاد سیاست** | تغییر معیار وابستگی محتوا |
| `DQ-253` | `84:26` | `DirectQuery` | مسیر واقعی `$svc->delete()` | `comment_dependency`: `dependencies_exist`, `user_preserved=true` | **پذیرفته برای پیشنهاد سیاست** | تغییر معیار وابستگی دیدگاه |
| `DQ-254` | `84:26` | `NoCaching` | مسیر واقعی `$svc->delete()` | `comment_dependency`: خواندن تازه داخل تراکنش | **پذیرفته برای پیشنهاد سیاست** | تغییر معیار وابستگی دیدگاه |
