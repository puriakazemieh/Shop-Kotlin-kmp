# P07-QA-AUTO-023B — ماتریس مستقل Customer Migration

- Status: TODO
- Size: M
- Depends on: P07-QA-AUTO-023A, P07-MIGRATION-SEC-022 و تعیین مسیر قابل‌پشتیبانی برای Theme-only
- Blocks: P07-QA-AUTO-023
- Parent: [P07-QA-AUTO-023](P07-QA-AUTO-023.md)
- Scope: export، delta و بازیابی روی بسته‌های مجاز و دادهٔ مصنوعی. مسیر غیرمجاز باید درخواست را رد کند و داده را حفظ کند. قرارداد و سیاست مصوب Migration برای Theme-only پیش‌نیاز آزمون این مسیر است.
- Acceptance: برای هر مسیر مجاز، hash ورودی و خروجی، شمارش رکوردها و بازگشت موفق ثبت شوند. این نتایج فقط به Gate سرویس Migration مربوط‌اند.
- Evidence: `docs/evidence/P07-QA-AUTO-023B/`.
