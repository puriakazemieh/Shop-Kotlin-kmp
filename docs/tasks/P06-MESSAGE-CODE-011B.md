# P06-MESSAGE-CODE-011B — ثبت یک‌باره و retry صف پیام

- Status: TODO
- Size: M
- Depends on: P06-MESSAGE-CODE-011A
- Blocks: P06-MESSAGE-CODE-011
- Scope: ثبت مشترک worker بر بستر WooCommerce Action Scheduler، بازیابی payload مجاز و dedupe پایدار. ارسال provider بیرونی در این کارت با adapter آزمایشی پوشش داده می‌شود. پذیرش provider در کارت‌های بعدی باقی می‌ماند.
- Acceptance: در هر سه حالت WordPress، event تکراری یک ارسال داشته باشد. خطای موقت retry محدود و خطای دائمی توقف داشته باشند. job مربوط به tenant دیگر یا قابلیت خاموش اجرا نشود. ثبت و اجرای co-install تکراری نباشند. ماتریس کامل provider در `P06-QA-AUTO-013` انجام می‌شود.
- Evidence: `docs/evidence/P06-MESSAGE-CODE-011B/` شامل زمان‌بندی و اجرای واقعی worker، شمارش job و شواهد بدون PII.
