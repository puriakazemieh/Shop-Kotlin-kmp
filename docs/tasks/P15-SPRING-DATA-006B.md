# P15-SPRING-DATA-006B — تمرین ارتقا و بازیابی snapshot مصنوعی Spring

- Status: DONE
- Phase/Area/Type: P15 / SPRING / DATA
- Priority/Risk/Size: P0/HIGH / S
- Owner: AI
- Completion authority: AI
- Parent: [P15-SPRING-DATA-006](P15-SPRING-DATA-006.md)
- Depends on: P15-SPRING-DATA-006A

## Scope

آزمون در PostgreSQL موقت Testcontainers و دادهٔ مصنوعی روی مخزن Spring. آزمون V2 را با Flyway ایجاد کند و با pg_dump تصویر بگیرد. تصویر در DB دوم همین کانتینر بازیابی شود. هیچ schema عملیاتی یا snapshot واقعی استفاده نشود. فقط آزمون سرور، صف و مدرک KMP تغییر می‌کنند. [قرارداد محصولات مستقل](../INDEPENDENT_PRODUCTS_SPEC_FA.md)، ADR-006 و RTK اعمال می‌شوند.

## Acceptance Criteria

- [x] نسخهٔ ۲ با دادهٔ مصنوعی و تاریخچهٔ Flyway dump می‌شود. ارتقای نسخهٔ منبع داده را حفظ می‌کند و اجرای تکراری دوباره migration اعمال نمی‌کند.
- [x] روی مقصد جداگانه، pg_restore تاریخچه و دادهٔ نسخهٔ قبل را بازمی‌گرداند. رکورد ایجادشده بعد از snapshot در پایگاه بازیابی‌شده وجود ندارد. سپس migration جاری بدون افت دادهٔ snapshot دوباره اعمال می‌شود.
- [x] نسخه، دستور، گزارش اجرا و محدودیت‌ها در شواهد ثبت شده‌اند. بررسی rollback روی دادهٔ واقعی در کارت مادر با مسئول داده باقی است.

## Evidence and rollback

گزارش در `docs/evidence/P15-SPRING-DATA-006B/summary.md`. snapshot و کانتینر به اجرای تست محدودند. حذف آزمون با revert کامیت سرور ممکن است و فایل‌های کاربر تغییر نمی‌کنند.

## Completion record

- Started at: 2027-01-01
- Completed at: 2027-01-01
- Commands and exit codes: آزمون اختصاصی و مجموعهٔ کامل ۱۴ تست سرور (۰).
- Evidence paths: [summary](../evidence/P15-SPRING-DATA-006B/summary.md)
- Remaining risks/blockers: پذیرش snapshot مجاز محیط هدف و تأیید مسئول داده در کارت مادر.
- Final status: DONE
