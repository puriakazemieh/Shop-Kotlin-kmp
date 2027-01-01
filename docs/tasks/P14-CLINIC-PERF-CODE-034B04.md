# P14-CLINIC-PERF-CODE-034B04 — پیمایش تاریخچهٔ پیام در KMP

- Status: DONE
- Phase/Area/Type: P14 / Clinic / CODE
- Priority/Risk/Size: P2 / HIGH / M
- Owner: AI
- Depends on: P14-CLINIC-PERF-CODE-034B04B
- Blocks: P14-CLINIC-PERF-CODE-034B05
- Parent: [P14-CLINIC-PERF-CODE-034B](P14-CLINIC-PERF-CODE-034B.md)

## دامنه و پذیرش

کلاینت KMP صفحهٔ جدید و سازگاری با هر دو backend را پشتیبانی کند. بارگذاری پیام‌های قدیمی، حالت خطا، ترتیب و عدم تکرار در رابط آزمایش شوند.

مسیرهای مجاز KMP clinic network, data, domain, UI and focused tests. فعالیت فقط در محیط آزمایشی و با پیام‌های ساختگی انجام شود. نتیجهٔ آزمون، محدودیت و بازگشت در docs/evidence/P14-CLINIC-PERF-CODE-034B04/ ثبت شود.

## تشخیص سازگاری

قابلیت صفحه‌ای از فیلد messagePageSchemaVersion در وضعیت احراز‌شدهٔ پیام خوانده شود. نبود فیلد روی backend قدیمی مسیر آرایه‌ای را حفظ می‌کند. خطای درخواست صفحه باعث بازگشت خودکار به مسیر قدیمی نمی‌شود.

## Completion record

- Final status: READY

- ۲۰۲۷/۰۱/۰۱ · Codex · [نتیجهٔ پذیرش و حدود بررسی](../evidence/P14-CLINIC-PERF-CODE-034B04/summary.md)
- Final status: DONE
