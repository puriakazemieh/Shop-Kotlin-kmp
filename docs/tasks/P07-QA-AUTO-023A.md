# P07-QA-AUTO-023A — ماتریس مستقل Seed

- Status: BLOCKED
- Size: M
- Depends on: [P07-SEED-CODE-031B](P07-SEED-CODE-031B.md)
- Blocks: P07-SEED-GATE-026
- Parent: [P07-QA-AUTO-023](P07-QA-AUTO-023.md)
- Scope: سنجش Seed روی ZIPهای base، تک‌قابلیت و ترکیبی، در Theme-only، Bridge-only و co-install. از WordPress و MariaDB یک‌بارمصرف و دادهٔ مصنوعی استفاده شود. پذیرش Customer Migration مستقل است.
- Acceptance: dry-run، اعمال، تکرار، resume و rollback با شمارش و hash داده ثبت شوند. Manifest همان میزبان و وضعیت قابلیت در تصمیم import تطبیق داشته باشند. خاموشی یا تغییر میزبان دادهٔ موجود را حذف نکند. یافتهٔ محصول که پذیرش را رد کند با شاهد ثبت شود.
- Evidence: `docs/evidence/P07-QA-AUTO-023A/` شامل fingerprint هر ZIP، فرمان‌ها، ماتریس HTTP و نتایج دیتابیس مصنوعی.

## Completion record

- ماتریس و معیارهای این کارت از [تقسیم ثبت‌شدهٔ قبلی](../evidence/P07-QA-AUTO-023/matrix-recheck.md) به صف منتقل شدند. QA از Gate تجاری Migration مستقل است.

### بازآزمایی روی نسخهٔ فعلی

- نتیجهٔ این بازآزمایی: `BLOCKED`
- [فرمان‌ها، نتایج و شواهد](../evidence/P07-QA-AUTO-023A/seed-host-matrix.md)
