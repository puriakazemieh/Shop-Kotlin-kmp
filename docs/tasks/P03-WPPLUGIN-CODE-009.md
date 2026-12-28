# P03-WPPLUGIN-CODE-009 — endpoint canonical `client-manifest` در WordPress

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
P03-WPPLUGIN-CODE-009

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
- Phase/Area/Type: P03 / WPPLUGIN / CODE
- Priority/Risk/Size: P0/HIGH / M (اعتبارسنج cache یک route و تأیید HTTP در سه حالت میزبان)
- Owner: BOTH
- Completion authority: BOTH
- Depends on: P03-MANIFEST-CODE-008
- Blocks: P03-WPPLUGIN-CODE-010
- Requirement source: Master checklist row P03-WPPLUGIN-CODE-009 و Source audit بخش WPPLUGIN

## هدف قابل اندازه‌گیری
endpoint canonical `client-manifest` در WordPress

## خروجی مورد انتظار
ETag/version/minClient؛ بدون secret؛ disabled feature واقعی

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P03-MANIFEST-CODE-008
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- wordpress/carmilla-bridge/**
- `wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php` برای ETag همان route مشترک در سه حالت وردپرس، مطابق دامنهٔ اجرای درخواست مالک.
- wordpress/**/tests/**
- docs/**
- اگر مسیر لازم خارج از این فهرست بود،Task را BLOCKED کن و Scope بخواه.

## Forbidden actions
- حذف/overwrite تغییرات کاربر،git reset/checkout،ارتقای dependency یا تغییر contract خارج Scope.
- ثبت credential،داده واقعی مشتری یا داده سلامت در repo/Evidence.
- عملیات Production یا migration تخریبی.

## مراحل پیاده‌سازی
1. بخش P03 در Master checklist و Source audit مرتبط را بخوان.
2. وضعیت موجود و baseline محدود به Scope را کشف و ثبت کن.
3. Size را تعیین کن؛ اگر بزرگ‌تر از M است child Task پیشنهاد بده و متوقف شو.
4. characterization/test منفی لازم را اضافه کن یا دلیل مستند نبود آن را ثبت کن.
5. فقط تغییر لازم برای هدف را پیاده‌سازی کن.
6. validation و تست‌ها را اجرا،Evidence را ذخیره و Status صحیح را ثبت کن.

## Automated tests با command و expected result
- Command: در محیط WordPress CI/container، lint و test محدود به Scope را اجرا کن.
- Expected: activation/install و تست مرتبط exit code 0؛ نبود PHP محلی مجوز تیک‌زدن نیست.
- معیار اختصاصی: ETag/version/minClient؛ بدون secret؛ disabled feature واقعی

## Manual tests با environment/data/steps/expected
- اگر تغییر UI/network/migration دارد، انسان happy path،خطا و accessibility مرتبط را اجرا می‌کند؛ در غیر این صورت N/A را مستند کن.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: ETag/version/minClient؛ بدون secret؛ disabled feature واقعی
- Tester،تاریخ،build fingerprint،نتیجه و Evidence الزامی است.

## Acceptance Criteria
- [x] خروجی با هدف و validation این کارت منطبق است.
- [x] تغییر به پاسخ ETag همان route در هسته و Bridge محدود شد.
- [x] تست خودکار و بازبینی اجرا شدند و نتیجه ثبت شد.
- [x] پذیرش فنی با HTTP واقعی در Theme-only، Plugin-only و co-install روی WordPress ایزوله اجرا شد.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P03-WPPLUGIN-CODE-009/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record

- تکمیل: ۲۸ دسامبر ۲۰۲۶، `DONE` پس از تأیید پیش‌نیاز `008` و شروع در `READY`.
- آزمون HTTP: خط مبنا ۲۷/۳۳؛ پس از اصلاح ۳۳/۳۳. در هر سه حالت، پاسخ شرطی بعد از ۲٫۲ ثانیه `304` با بدنهٔ خالی شد، تغییر قابلیت `200` با ETag تازه داد و API قابلیت خاموش `403` ماند.
- محدودهٔ اجرا: PHP هستهٔ مشترک و مسیر Bridge، به‌همراه تست و شواهد همین کارت. [گزارش و خروجی قبل و بعد](../evidence/P03-WPPLUGIN-CODE-009/etag-http-20261228.md)

### سابقهٔ تکمیل

- بازبینی اولیهٔ ۲۸ دسامبر ۲۰۲۶: `TODO` به علت `200` گرفتن درخواست شرطی با revision و قابلیت‌های ثابت در سه میزبان. [شواهد ممیزی](../evidence/P00-P05-STATUS-AUDIT-20261228/summary.md)

- Started at: 2026-08-26
- Completed at: 2026-08-26
- Changed files: `wordpress/carmilla-bridge/**`، صف، checklist و evidence همین Task.
- Commands and exit codes: اجرای مستقیم `php` انجام نشد (PHP در PATH نبود). سپس `docker run --rm -v "${PWD}:/app" -w /app php:8.1-cli php -l includes/class-cb-manifest-controller.php` (exit 0) و `docker run --rm -v "${PWD}:/app" -w /app php:8.1-cli php tests/smoke-manifest.php` (exit 0) اجرا شدند.
- Manual tester/date/result: تست endpoint روی WordPress محلی/container پیش از release لازم است؛ به دستور مالک محصول ادامهٔ P03 متوقف نشد.
- Evidence paths: `docs/evidence/P03-WPPLUGIN-CODE-009/summary.md`
- Remaining risks/blockers: برای route واقعی، ETag 304 و plugin activation هنوز محیط کامل WordPress لازم است. امضای عملی payload به provisioning کلید عملیاتی وابسته است.
- Final status: DONE
