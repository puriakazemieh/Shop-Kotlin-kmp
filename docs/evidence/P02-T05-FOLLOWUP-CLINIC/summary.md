# اجرای اولیهٔ `P02-T05-FOLLOWUP-CLINIC` — شواهد Docker برای رفع `DQ-258`

- **کامیت پایه (`HEAD`):** `11732556f5d2ac5e333c3ae9a01b3a0d26f06a40` (`develop`)
- **زمان اجرای آزمون Docker:** `2026-12-27T07:19:11.548Z`
- **وضعیت کارت در زمان این اجرا:** `BLOCKED` (اصلاح محلی `DQ-258` راستی‌آزمایی شد و دو معیار خارجی هنوز باز بودند.)
- **گزارش خام Docker:** [docker_test_report.json](docker_test_report.json)

**نتیجهٔ بعدی:** اسکن زندهٔ `Plugin Check` در PR شمارهٔ ۳۹، حذف `DQ-258` و ۲۰ یافتهٔ قدیمی را تأیید کرد. اصلاح `DQ-258` در `db33411c` مرج شد و ۱۱ استثنا در رکورد تصمیم نهایی ثبت شدند. وضعیت جاری کارت `DONE` است. [PR شمارهٔ ۳۹](https://github.com/puriakazemieh/Shop-Kotlin-kmp/pull/39) · [رکورد تصمیم نهایی](../P02-T05-FOLLOWUP-CLINIC-APPROVED-11-20261227/decision.md)

## ۱. رفع `DQ-258` در سورس و راستی‌آزمایی واقعی Docker (`DONE`)

- **فایل اصلاح‌شده:** `wordpress/carmilla-bridge/includes/class-cb-clinic-controller.php` (خطوط `90–110`، متد `booked_slot_times()`).
- **تغییر:** افزودن `wp_cache_get()` / `wp_cache_set()` با کلید `booked_slots_<tid>`، گروه `carmilla_clinic_slots` و TTL برابر `60s`، هم‌راستا با ابطال کشِ موجود در `AppointmentBookingService::book()` و `cancel()`. در صورت خطای دیتابیس (`$wpdb->last_error !== ''`) مقدار `null` برگردانده می‌شود و خطا هرگز کش نمی‌شود (fail-closed با پاسخ `503`).
- **محیط آزمون دورریختنی:** WordPress `6.4.3` / PHP `8.1.27` / MariaDB `10.6.28-MariaDB-ubu2204` (`tablePrefix: qa_63a0703b7638_`).
- **بستهٔ آزموده‌شده:** `PACKED=164`، `zipSha256: 09d0d53e02075cc1bb6d291dd8ea7fd8189aa622482f12ff41b45d3b98009122`.
- **`php -l`:** `exitCode=0` — بدون خطای نحوی در `class-cb-clinic-controller.php`.
- **پاک‌سازی کانتینرها:** `{"wp":0,"db":0}`.

| سناریو | HTTP | `slot_count` | `sql_queries` | `cached_value` / نتیجه |
| --- | --- | --- | --- | --- |
| خواندن سرد (`cold_read`) | `200` | `1` | `1` | `[]` |
| خواندن تکراری گرم (`warm_cache_hit`) | `200` | `1` | `0` | `[]` |
| پس از رزرو REST (`book_status=201`) | `200` | `0` | `1` | `["2026-12-28 07:19:25"]` |
| پس از لغو REST (`cancel_status=200`) | `200` | `1` | `1` | `[]` |
| خطای دیتابیس (جدول ناموجود) | `503` | — | — | `cache_after_error=false` (fail-closed) |

**نتیجه کلی پروب:** `all_pass: true`، `exitCode: 0`.

## ۲. معیارهای باز در زمان اجرای اولیه

1. **تأیید صریح مالک برای `11` استثنای پیشنهادی:**
   - **`DQ-210` تا `DQ-219` (`10` مورد):** `AppointmentBookingService.php:232-280` — شواهد در [summary.md](../P02-T05-G8B-CANCEL/summary.md) (کامیت `87250561`).
   - **`DQ-257` (`1` مورد):** `class-cb-clinic-controller.php:94` (`DirectQuery`) — شواهد در [summary.md](../P02-T05-G8C-SLOTS/summary.md) (کامیت `f4011114`).
2. **اسکن زندهٔ `WordPress Plugin Check 2.1.0` برای `20` یافتهٔ اصلاح‌شده:**
   - **`DQ-259` تا `DQ-278` (`20` مورد):** شاخه‌های قدیمی مرده در کامیت `acd00aba` حذف شده‌اند ([summary.md](../P02-T05-G8E-CLEANUP/summary.md))؛ تأیید نهایی نیازمند اجرای زندهٔ CI در GitHub است (دسترسی محلی به `github.com`/`wordpress.org` با خطای TLS `SSL_ERROR_SYSCALL` مسدود است).

## ۳. محدودیت‌ها و فایل‌های دست‌نخورده

- `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، `ruleset`، وضعیت `P02-T05` (`[x]`) و PR `#37` تغییر نکرده‌اند.
- تمامی تغییرات قبلی کاربر در مخزن حفظ شده‌اند و هیچ کامیتی در این نوبت ثبت نشده است.
