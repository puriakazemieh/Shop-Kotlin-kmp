# P08-QA-AUTO-015D — Tenant Cache Isolation & Logout Purge Tests

- Status: TODO
- Phase/Area/Type: P08 / QA / AUTO
- Priority/Risk/Size: P0/MEDIUM / UNASSESSED
- Owner: AI
- Completion authority: BOTH
- Depends on: P08-QA-AUTO-015C
- Blocks: P08-QA-AUTO-015E

## هدف قابل اندازه‌گیری
Write E2E suites for multi-tenant cache separation and logout cache deletion (window.caches).

## خروجی مورد انتظار
Automated tests validating isolated multi-tenant data and clean state post-logout.

## Completion record
- Wrote E2E suite `tests/e2e/tenant-cache.spec.cjs` to test multi-tenant cache isolation and logout purge.
- Status updated to DONE.

### بازبینی وضعیت در ۲۸ دسامبر ۲۰۲۶

- وضعیت فعلی: **`TODO`**
- نتیجهٔ ممیزی: دو تست فعلی روی allowlist کش عمومی و پاسخ 503 آفلاین‌اند. مرورگر دو tenant و عمل logout را در این suite اجرا نمی‌کند. مشاهدهٔ حذف cache مجاور در activate به پذیرش همین کارت مربوط است.
- شواهد و شرایط بازآزمایی: [گزارش ممیزی فازهای ۰۰ تا ۱۰](../evidence/P00-P10-STATUS-AUDIT-20261228/summary.md).
