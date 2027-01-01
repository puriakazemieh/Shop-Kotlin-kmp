# P15-SPRING-API-004A — وضعیت عددی JSON خطا

- Status: DONE
- Phase/Area/Type: P15 / SPRING / API
- Priority/Risk/Size: P0/HIGH / S
- Owner: AI
- Completion authority: AI
- Parent: [P15-SPRING-API-004](P15-SPRING-API-004.md)
- Depends on: P03-MANIFEST-GATE-022

## Scope

همهٔ سازندگان ApiError در Spring، قرارداد OpenAPI و پاسخ واقعی HTTP محلی برای ۴۰۰، ۴۰۱ و ۴۰۳. قرارداد KMP و وردپرس فقط خوانده و تطبیق داده می‌شود.

مسیرهای مجاز: مخزن Spring و docs/** در KMP. [قرارداد محصولات مستقل](../INDEPENDENT_PRODUCTS_SPEC_FA.md)، ADR-006 و RTK اعمال می‌شوند. تغییر Production یا ثبت credential و دادهٔ مشتری خارج از محدوده است.

## Acceptance Criteria

- [x] پاسخ Spring برای هر سه مسیر شامل status عددی مطابق HTTP، code عددی و errorCode پایدار باشد. آزمون parser موجود KMP برای هر دو قالب transition موفق باشد. هیچ رفتار مجوز یا تصمیم پرداخت تغییر نکند.
- [x] محیط، SHA مبنا و خروجی، دستورها و نتیجهٔ واقعی در مدرک ثبت شده‌اند. راه بازگشت با revert موجود است.

## Evidence

`docs/evidence/P15-SPRING-API-004A/summary.md`

## Completion record

- Started at: 2027-01-01
- Completed at: 2027-01-01
- Commands and exit codes: آزمون مشخصه‌سازی پیش از اصلاح (۱ طبق انتظار)، ۱۵ تست سرور و دو تست سازگاری KMP پس از اصلاح (۰)، بررسی Ruby YAML (۰).
- Evidence paths: [summary](../evidence/P15-SPRING-API-004A/summary.md)
- Remaining risks/blockers: مقایسهٔ کامل دو backend و سه حالت وردپرس در زیرکارهای B تا D و پذیرش کارت مادر.
- Final status: DONE
