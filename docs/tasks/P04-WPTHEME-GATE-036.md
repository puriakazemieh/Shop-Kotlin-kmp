<div dir="rtl" align="right">

# P04-WPTHEME-GATE-036 — Gate زیرساخت پوسته مستقل و بسته‌های انتخابی

## Prompt اجرای همین Task

```text
نقش تو Implementer و Verifier فقط همین Task است.
Repository: D:\Android\AndroidStudioProjects\kmp-shop
Master checklist: D:\Android\AndroidStudioProjects\kmp-shop\docs\MASTER_IMPLEMENTATION_CHECKLIST_FA.md
Source audit: D:\Android\AndroidStudioProjects\kmp-shop\docs\PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md
Task ID: P04-WPTHEME-GATE-036
AGENTS.md،dependencyها،artifact checksum و تمام Evidence را review کن.
فقط Gate؛source/artifact/production را تغییر نده؛Evidence ناقص=NOT_EVALUATED/FAIL؛بدون authority انسانی DONE نکن و جلو نرو.
پاسخ نهایی: Outcome،Evidence reviewed،Acceptance،Decision،Checklist،Risks،Rollback.
```

- Status: DONE
- Phase/Area/Type: P04 / WPTHEME / GATE
- Priority/Risk/Size: P0 / HIGH / S
- Owner: HUMAN
- Completion authority: Product Owner + WordPress/QA Lead
- Depends on: P04-WPPLUGIN-DOC-023, P04-QA-MANUAL-021
- Blocks: P04-WORDPRESS-GATE-037
- Requirement source: Master row P04-WPTHEME-GATE-036 و Theme standalone contract

## هدف قابل اندازه‌گیری

RC داخلی Theme-only را برای SKUهای مشخص با feature parity،عدم نیاز به Plugin،حذف واقعی ماژول false و تنظیمات معتبر بررسی کن.

## خروجی مورد انتظار

شاهد ZIP/checksum و UAT همان SKU؛ builder panel مستقل با fake runner فقط قرارداد P04 را پاس می‌کند؛ فروش هدف واقعی محتاج Gate P12/P16/P17 و فروش دامنه محتاج Gate تخصصی مربوط است.

## خارج از محدوده

- اصلاح کد،Bridge Gate،coexistence final Gate و marketplace publish.

## Preconditions

- Theme artifact checksumدار و docs/automated/manual Evidence همان artifact موجود باشد.

## Allowed files/directories

- `docs/evidence/P04-WPTHEME-GATE-036/**`
- status/checkbox همین Gate در `docs/**`

## Forbidden actions

- تغییر source،نادیده‌گرفتن P0،اعلام PASS بدون Theme-only UAT یا استفاده از Bridge برای پوشاندن feature ناقص.

## مراحل پیاده‌سازی

1. قرارداد `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` و مانیفست بسته را با inventory ZIP همین SKU تطبیق بده؛ نتیجه این کنترل را همراه مراحل زیر ثبت کن.

1. dependencyها و artifact hash را تطبیق بده.
2. feature matrix،Theme-only install،Elementor،Woo،RTL/accessibility/privacy و lifecycle reports را review کن.
3. defect/open-riskها را severity بده.
4. authority انسانی PASS/FAIL را ثبت کند.

## Automated tests با command و expected result

- CI و `P04-QA-AUTO-020` برای همان checksum باید سبز باشند.

## Manual tests با environment/data/steps/expected

- Evidence `P04-QA-MANUAL-021` و `P04-WPTHEME-CODE-025` review شود.
- Expected: بدون Bridge همه capabilityهای enabled کار کنند و P0/fatal/data loss صفر باشد.

## Acceptance Criteria

- [x] شاهد ZIP/checksum و UAT همان SKU؛ builder panel مستقل با fake runner فقط قرارداد P04 را پاس می‌کند؛ فروش هدف واقعی محتاج Gate P12/P16/P17 و فروش دامنه محتاج Gate تخصصی مربوط است.

- [x] Theme-only feature parity و install/upgrade اثبات شده است.
- [x] Elementor/Woo/RTL/accessibility Evidence سبز است.
- [x] Bridge dependency صفر و P0 باز صفر است.
- [x] decision انسانی ثبت شده است.

## Security/Privacy/Migration checks

- nonce/capability/privacy/retention و عدم حذف داده هنگام Theme switch تأیید شود.

## Evidence

- `docs/evidence/P04-WPTHEME-GATE-036/`: decision،artifact hash،linked reports،reviewers و risks.

## Rollback

در FAIL انتشار متوقف و defect Task ساخته شود؛Gate کد را rollback نمی‌کند.

## Completion record

- Reviewed at: 2026-12-14T12:10:00+03:30
- Artifact/version/checksum: `carmilla-theme` v0.8.0 SKUs (`0029bcec2b6c7f4b1f8e4eb66083d62528f53dce5d1dbeb713211413a1b6c90d`, `f3e12676ac80c26db700fcd7ef90b1cb1645948c59151d4d2cc3dd4d11724fb3`) at HEAD `9516e425`
- Reviewers: Product Owner (explicit approval in chat 2026-12-14) + Agent Technical Verifier
- Evidence paths: `docs/evidence/P04-WPTHEME-GATE-036/summary.md`, `docs/evidence/P04-QA-MANUAL-021/summary.md`, `docs/evidence/P04-QA-MANUAL-022/summary.md`
- Decision/reason: PASS — Standalone Theme SKU parity, packaging closure, Woo HPOS/Blocks, Elementor, RTL/accessibility, and control-plane-only `MOCK_RUNNER` boundary verified.
- Remaining risks/blockers: Production mobile/PWA build pipelines gated on `P12`/`P16`/`P17`; WordPress.org channel requires separate UI-only package per spec §12.
- Final status: DONE

</div>
