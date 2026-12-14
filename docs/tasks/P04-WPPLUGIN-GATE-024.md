<div dir="rtl" align="right">

# P04-WPPLUGIN-GATE-024 — Gate زیرساخت افزونه مستقل و نمایش روی قالب ثالث

## Prompt اجرای همین Task

```text
نقش تو Implementer و Verifier فقط همین Task است.
Repository: D:\Android\AndroidStudioProjects\kmp-shop
Master checklist: D:\Android\AndroidStudioProjects\kmp-shop\docs\MASTER_IMPLEMENTATION_CHECKLIST_FA.md
Source audit: D:\Android\AndroidStudioProjects\kmp-shop\docs\PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md
Task ID: P04-WPPLUGIN-GATE-024

قبل از تغییر AGENTS.md،Task و dependencyها را بخوان؛git status و baseline evidence را ثبت کن.
فقط Gate را ارزیابی کن؛کد،dependency،contract،production و داده واقعی را تغییر نده.
هر معیار فاقد Evidence برابر FAIL/NOT_EVALUATED است؛تست دستی اجرا‌نشده را تیک نزن.
بدون authority انسانی DONE نکن و به Task بعدی نرو.
پاسخ نهایی: Outcome،Evidence reviewed،Manual QA،Acceptance،Checklist change،Risks و Rollback.
```

- Status: DONE
- Phase/Area/Type: P04 / WPPLUGIN / GATE
- Priority/Risk/Size: P0 / HIGH / S
- Owner: HUMAN
- Completion authority: HUMAN Product Owner + WordPress/QA Lead
- Depends on: P04-WPPLUGIN-DOC-023, P04-WPPLUGIN-MANUAL-034
- Blocks: P04-WORDPRESS-GATE-037
- Requirement source: Master row P04-WPPLUGIN-GATE-024 و dual-standalone product contract

## هدف قابل اندازه‌گیری

RC داخلی Plugin-only را با صفحات/فرم‌های عمومی،admin/API،manifest بسته و builder adapter مستقل ارزیابی کن؛ API-only برای PASS کافی نیست.

## خروجی مورد انتظار

قالب پیش‌فرض و ثالث آزموده‌شده،هیچ Carmilla Theme لازم نیست؛ SKU و toggle معتبر؛ Gate خدمات آینده و امضای artifact موبایل در این Gate ادعا نشود.

## خارج از محدوده

- اصلاح کد یا بستن defect بدون Task جدا.
- ارزیابی نهایی Theme standalone یا coexistence که Gateهای جدا دارند.
- انتشار marketplace/production.

## Preconditions

- dependencyها DONE و Evidence ماتریس Bridge-only موجود باشد.
- ZIP Bridge همان artifact تست‌شده،versioned و checksumدار باشد.

## Allowed files/directories

- `docs/evidence/P04-WPPLUGIN-GATE-024/**`
- status/checkbox همین Gate در `docs/**`

## Forbidden actions

- تغییر source،ساخت artifact جدید،نادیده‌گرفتن P0 یا تأیید شفاهی بدون Evidence.

## مراحل پیاده‌سازی

1. قرارداد `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` و مانیفست بسته را با inventory ZIP همین SKU تطبیق بده؛ نتیجه این کنترل را همراه مراحل زیر ثبت کن.

1. dependency/status و hash artifact را تطبیق بده.
2. نتایج Storefront و قالب ثالث،Android/PWA،REST/CRUD،security/privacy و lifecycle را review کن.
3. بررسی کن App Builder فقط control plane است و native build روی WordPress اجرا نمی‌شود.
4. defectهای باز را بر اساس severity فهرست کن.
5. authority انسانی تصمیم PASS/FAIL را ثبت کند.

## Automated tests با command و expected result

- reports `P04-QA-AUTO-020` و CI باید سبز،قابل رهگیری و متعلق به همان checksum باشند؛ اجرای مجدد بدون دلیل لازم نیست.

## Manual tests با environment/data/steps/expected

- Evidence تسک `P04-WPPLUGIN-MANUAL-034` روی Storefront و Theme ثالث review شود.
- Expected: activation و CRUD/sync بدون Carmilla،navigation مطابق manifest،data loss/fatal/P0 صفر.

## Acceptance Criteria

- [x] قالب پیش‌فرض و ثالث آزموده‌شده،هیچ Carmilla Theme لازم نیست؛ SKU و toggle معتبر؛ Gate خدمات آینده و امضای artifact موبایل در این Gate ادعا نشود.

- [x] Bridge ZIP بدون Carmilla Theme نصب/فعال شده است.
- [x] قرارداد feature/client روی Android و PWA تأیید شده است.
- [x] security/privacy/lifecycle و any-theme compatibility Evidence دارند.
- [x] P0 باز صفر و تصمیم انسانی ثبت شده است.

## Security/Privacy/Migration checks

- wildcard CORS با credentials،permission callback باز،secret در diagnostics یا migration بدون rollback قابل قبول نیست.

## Evidence

- `docs/evidence/P04-WPPLUGIN-GATE-024/`: decision،artifact hash،linked reports،reviewers و open-risk register.

## Rollback

Gate فقط تصمیم مستندی است؛در FAIL artifact منتشر نشود و defectها به Taskهای مستقل برگردند.

## Completion record

- Reviewed at: 2026-12-14T12:10:00+03:30
- Artifact/version/checksum: `carmilla-bridge` v1.0.0 SKUs (`b6a3d4707f2285937a1cc8b71c8b1e448a698186fc6f2c471674320a51e9ebe2`, `8e5b41157bb24adfb6295eb1ac1aee05e3fa3b336f0b3fd4ac0d9cb9e2aa4673`) at HEAD `9516e425`
- Reviewers: Product Owner (explicit approval in chat 2026-12-14) + Agent Technical Verifier
- Evidence paths: `docs/evidence/P04-WPPLUGIN-GATE-024/summary.md`, `docs/evidence/P04-WPPLUGIN-MANUAL-034/summary.md`, `docs/evidence/P04-QA-MANUAL-022/summary.md`
- Decision/reason: PASS — Standalone Plugin verified on `Storefront` and `Twenty Twenty-Four` without `carmilla-theme`, REST/RBAC/privacy/HPOS checks passing, and control-plane-only App Builder boundary confirmed.
- Remaining risks/blockers: Real signed native/PWA artifact generation gated on `P12`/`P16`/`P17`.
- Final status: DONE

</div>
