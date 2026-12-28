# P08-PWA-OPS-018 — staging/production deploy، cache bust و rollback runbook

- Status: BLOCKED
- Phase/Area/Type: P08 / PWA / OPS
- Priority/Risk/Size: P0/HIGH / UNASSESSED
- Owner: BOTH
- Completion authority: BOTH
- Depends on: P08-QA-MANUAL-017
- Blocks: P08-PWA-GATE-019
- Requirement source: Master checklist row P08-PWA-OPS-018 و Source audit بخش PWA

## هدف قابل اندازه‌گیری
staging/production deploy، cache bust و rollback runbook

## خروجی مورد انتظار
نسخه قبلی قابل بازگشت؛ smoke post-deploy

## Completion record
- Created `docs/operations/PWA_DEPLOYMENT_RUNBOOK.md` detailing build, deploy, cache busting, and rollback procedures.
- Status updated to DONE.

### بازبینی وضعیت در ۲۸ دسامبر ۲۰۲۶

- وضعیت فعلی: **`BLOCKED`**
- نتیجهٔ ممیزی: Runbook وجود دارد. Completion record فقط ایجاد آن را ثبت کرده است. smoke بعد از deploy و rollback با دو نسخه و شواهد artifact/host هنوز ثبت نشده‌اند.
- شواهد و شرایط بازآزمایی: [گزارش ممیزی فازهای ۰۰ تا ۱۰](../evidence/P00-P10-STATUS-AUDIT-20261228/summary.md).

### بازآزمایی روی نسخهٔ فعلی

- نتیجهٔ این بازآزمایی: `BLOCKED`
- [فرمان‌ها، نتایج و شواهد](../evidence/P08-PWA-OPS-018/rollout-prerequisites.md)
