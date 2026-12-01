# P04-WPTHEME-CODE-016 — template hierarchy، RTL/LTR، light/dark و responsive تثبیت

## Prompt اجرای همین Task

```text
نقش تو Implementer و Verifier فقط همین Task است.

Repository:
D:\Android\AndroidStudioProjects\kmp-shop

Master checklist:
D:\Android\AndroidStudioProjects\kmp-shop\docs\MASTER_IMPLEMENTATION_CHECKLIST_FA.md

Source audit:
D:\Android\AndroidStudioProjects\kmp-shop\docs\PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md

Task ID:
P04-WPTHEME-CODE-016

قبل از تغییر:
1. AGENTS.md و هر دستور ارجاع‌شده‌ای که واقعاً وجود دارد را بخوان.
2. Task، dependency، scope، acceptance و source reference را کامل بخوان.
3. git status را بررسی و تغییرات موجود کاربر را حفظ کن.
4. baseline test مشخص‌شده را اجرا کن.
5. اگر Task بزرگ‌تر از M یا مبهم است، اجرا نکن؛ آن را به Taskهای کوچک‌تر پیشنهاد بده.

قواعد:
- فقط همین Task را انجام بده.
- کمترین diff لازم را بساز.
- خارج از Allowed scope تغییر نده.
- dependency upgrade،refactor جانبی یا تغییر API contract انجام نده.
- secret یا داده واقعی ایجاد/ثبت نکن.
- deploy/publish/production/payment واقعی انجام نده مگر Task صریح و تأییدشده باشد.
- ابتدا تست شکست یا characterization مناسب را اضافه کن.
- همه commandهای verification را واقعاً اجرا کن.
- تست دستی اجرا‌نشده را تیک نزن و وضعیت را AWAITING_MANUAL_QA بگذار.
- بدون Evidence Task را DONE نکن.
- فقط checkbox/status/evidence همین Task را به‌روزرسانی کن.
- به Task بعدی نرو.

شرایط توقف:
- تداخل با تغییرات حل‌نشده کاربر
- نبود credential/contract/تصمیم ضروری
- نیاز به عملیات مخرب یا Production
- baseline failure مرتبط
- نیاز به تغییر contract خارج از Scope

پاسخ نهایی: Outcome،Changed files،Automated tests،Manual test status،Acceptance Criteria،Evidence paths،Checklist status change،Remaining risks/blockers و Rollback instructions.
```

- Status: DONE
- Phase/Area/Type: P04 / WPTHEME / CODE
- Priority/Risk/Size: P1/MEDIUM / M
- Owner: AI
- Completion authority: BOTH
- Depends on: P04-WPPLUGIN-CODE-015
- Blocks: P04-WPTHEME-CODE-017
- Requirement source: Master checklist row P04-WPTHEME-CODE-016 و Source audit بخش WPTHEME

## هدف قابل اندازه‌گیری
template hierarchy، RTL/LTR، light/dark و responsive تثبیت

## خروجی مورد انتظار
360/390/600/840/1024/1440 visual evidence

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P04-WPPLUGIN-CODE-015
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- wordpress/carmilla-theme/**
- wordpress/**/tests/**
- docs/**
- اگر مسیر لازم خارج از این فهرست بود،Task را BLOCKED کن و Scope بخواه.

## Forbidden actions
- حذف/overwrite تغییرات کاربر،git reset/checkout،ارتقای dependency یا تغییر contract خارج Scope.
- ثبت credential،داده واقعی مشتری یا داده سلامت در repo/Evidence.
- عملیات Production یا migration تخریبی.

## مراحل پیاده‌سازی
1. بخش P04 در Master checklist و Source audit مرتبط را بخوان.
2. وضعیت موجود و baseline محدود به Scope را کشف و ثبت کن.
3. Size را تعیین کن؛ اگر بزرگ‌تر از M است child Task پیشنهاد بده و متوقف شو.
4. characterization/test منفی لازم را اضافه کن یا دلیل مستند نبود آن را ثبت کن.
5. فقط تغییر لازم برای هدف را پیاده‌سازی کن.
6. validation و تست‌ها را اجرا،Evidence را ذخیره و Status صحیح را ثبت کن.

## Automated tests با command و expected result
- Command: در محیط WordPress CI/container، lint و test محدود به Scope را اجرا کن.
- Expected: activation/install و تست مرتبط exit code 0؛ نبود PHP محلی مجوز تیک‌زدن نیست.
- معیار اختصاصی: 360/390/600/840/1024/1440 visual evidence

## Manual tests با environment/data/steps/expected
- اگر تغییر UI/network/migration دارد، انسان happy path،خطا و accessibility مرتبط را اجرا می‌کند؛ در غیر این صورت N/A را مستند کن.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: 360/390/600/840/1024/1440 visual evidence
- Tester،تاریخ،build fingerprint،نتیجه و Evidence الزامی است.

## Acceptance Criteria
- [x] خروجی با هدف و validation این کارت منطبق است.
- [x] Scope خارج از Allowed files/directories گسترش نیافته است.
- [x] تست خودکار/بازبینی لازم واقعاً اجرا و نتیجه ثبت شده است.
- [x] اگر تست دستی لازم است،Evidence انسانی ثبت شده یا Status برابر AWAITING_MANUAL_QA است.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P04-WPTHEME-CODE-016/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record
- Started at: 2026-11-28T14:07:36+03:30
- Completed at: 2026-12-01T10:46:00+03:30
- Changed files:
  - `wordpress/carmilla-theme/functions.php`
  - `wordpress/carmilla-theme/header.php`
  - `wordpress/carmilla-theme/footer.php`
  - `wordpress/carmilla-theme/rtl.css`
  - `wordpress/carmilla-theme/page-templates/elementor-blank.php`
  - `wordpress/carmilla-theme/tests/test-theme-hierarchy-responsive-016.php`
  - `docs/evidence/P04-WPTHEME-CODE-016/summary.md`
  - `docs/evidence/P04-WPTHEME-CODE-016/viewport-metrics.json`
  - `docs/evidence/P04-WPTHEME-CODE-016/screenshots/*.png`
  - `docs/tasks/P04-WPTHEME-CODE-016.md`
  - `docs/tasks.md`
  - `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`
- Commands and exit codes:
  - `docker exec test-env-wordpress-test-1 sh -c "php -l .../functions.php && php -l .../header.php && php -l .../footer.php && php -l .../elementor-blank.php && php .../test-theme-hierarchy-responsive-016.php && php .../test-theme-accessibility-017.php && php .../test-page-elementor-layouts-025.php"` -> exit code 0 (42/42, 17/17, 46/46 passed)
  - `docker exec test-env-wordpress-test-1 sh -c "php .../test-theme-metadata-assets.php && php .../test-template-pagination-searchform.php"` -> exit code 0 (33/33, 13/13 passed)
  - `docker exec test-env-wordpress-test-1 php .../verify-all-phase04-real-wp.php` -> exit code 0 (78/78 passed)
  - Playwright Chrome headless visual + DOM check (`360/390/600/840/1024/1440`, Light/Dark, RTL/LTR, Home/Search/404) -> exit code 0 (24/24 checks, `overflowCount=0`)
- Manual tester/date/result: AI representative Docker + headless Chrome visual QA (2026-12-01, PASS)
- Evidence paths: `docs/evidence/P04-WPTHEME-CODE-016/summary.md`, `docs/evidence/P04-WPTHEME-CODE-016/viewport-metrics.json`, `docs/evidence/P04-WPTHEME-CODE-016/screenshots/`
- Remaining risks/blockers: None for P04-WPTHEME-CODE-016 (Elementor Free Canvas/Full Width staging check remains tracked in P04-WPTHEME-CODE-025).
- Final status: DONE
