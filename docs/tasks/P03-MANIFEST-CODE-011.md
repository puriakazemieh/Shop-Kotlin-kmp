# P03-MANIFEST-CODE-011 — bootstrap state و source precedence: فایل generated/local قابل ویرایش برای هر app، سپس manifest معتبر tenant؛ قبل از NavHost و با last-known-good م...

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
P03-MANIFEST-CODE-011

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
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0/HIGH / S (ارزیابی مجدد والد پس از تکمیل 011B)
- Owner: AI
- Completion authority: BOTH
- Depends on: P03-WPPLUGIN-CODE-010, P03-MANIFEST-CODE-011B
- Blocks: P03-MANIFEST-CODE-012
- Requirement source: Master checklist row P03-MANIFEST-CODE-011 و Source audit بخش MANIFEST

## هدف قابل اندازه‌گیری
bootstrap state و source precedence: فایل generated/local قابل ویرایش برای هر app، سپس manifest معتبر tenant؛ قبل از NavHost و با last-known-good محدود

## خروجی مورد انتظار
چهار boolean اصلی بدون تغییر source پراکنده قابل تنظیم؛ invalid/remote-over-ceiling fail-closed؛ retry/error UX

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P03-WPPLUGIN-CODE-010 و P03-MANIFEST-CODE-011B
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- composeApp/**
- core/**
- feature/**
- wordpress/carmilla-bridge/**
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
- Command baseline: .\gradlew.bat :composeApp:compileKotlinJvm و سپس task هدفی که پس از discovery مشخص می‌شود.
- Command وب در صورت تغییر: .\gradlew.bat :composeApp:compileKotlinJs
- Expected: commandهای محدود به Scope exit code 0 و report ذخیره‌شده داشته باشند.
- معیار اختصاصی: چهار boolean اصلی بدون تغییر source پراکنده قابل تنظیم؛ invalid/remote-over-ceiling fail-closed؛ retry/error UX

## Manual tests با environment/data/steps/expected
- اگر تغییر UI/network/migration دارد، انسان happy path،خطا و accessibility مرتبط را اجرا می‌کند؛ در غیر این صورت N/A را مستند کن.
- Environment/device/browser و داده synthetic را ثبت کن.
- انتظار: چهار boolean اصلی بدون تغییر source پراکنده قابل تنظیم؛ invalid/remote-over-ceiling fail-closed؛ retry/error UX
- Tester،تاریخ،build fingerprint،نتیجه و Evidence الزامی است.

## Acceptance Criteria
- [x] خروجی با هدف و validation این کارت منطبق است. پذیرش 011B تکمیل شد و ترتیب منابع و اعتبار کش با آزمون JVM و HTTP تأیید شدند.
- [x] Scope خارج از Allowed files/directories گسترش نیافته است.
- [x] تست خودکار/بازبینی لازم واقعاً اجرا و نتیجه ثبت شده است.
- [x] سناریوی مرورگری این کارت روی بیلد تازهٔ PWA و با کلیک واقعی آزموده شد. پذیرش محیط منتشرشده در کارت‌های P03-QA-MANUAL-020 و P03-QA-MANUAL-027 ردیابی می‌شود.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P03-MANIFEST-CODE-011/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record

- ۲۸ دسامبر ۲۰۲۶، Codex: پس از تأیید تکمیل `010` و `011B`، کارت از `TODO` به `READY` و پس از آزمون‌ها به `DONE` رفت.
- تغییرها: آزمون JVM با HTTP روی loopback و ابزار بازتولید Chrome برای بررسی مسیر اجرایی موجود. ۶۲ آزمون capabilities و ۲۵ آزمون Compose پاس شدند. کامپایل JVM و JS و ساخت بیلد توسعهٔ PWA موفق شدند.
- پذیرش روی Chrome و بیلد ثبت‌شده: پیش از دریافت Manifest ناوبری و کاتالوگ باز نشدند. Manifest نامعتبر تنظیمات محلی و پیام حالت امن را فعال کرد. «تلاش دوباره» Manifest معتبر را اعمال کرد. JVM استفاده از کش معتبر در `304` و `503` و fallback محلی در زمان انقضا را تأیید کرد. [فرمان‌ها، اثرانگشت بیلد، خروجی و تصاویر](../evidence/P03-MANIFEST-CODE-011/bootstrap-precedence-20261228.md)
- QA روی محیط منتشرشده در `020` و `027` باقی است. برای بازگشت از تغییرهای این نوبت فقط آزمون جدید، فایل‌های شواهد جدید و تغییر وضعیت همین کارت را برگردانید. کد اجرایی، قرارداد و داده تغییری نکردند.

### سابقهٔ تکمیل

در ممیزی ۲۸ دسامبر ۲۰۲۶ ابتدا کارت به‌دلیل وابستگی به اعتبار زمانی و حداقل نسخه در `011B` بازگشایی شد. [شواهد ممیزی](../evidence/P00-P05-STATUS-AUDIT-20261228/summary.md)

**تکمیل مجدد در ۲۷ دسامبر ۲۰۲۶ — وضعیت ثبت‌شده در آن تاریخ `DONE`**

اعتبارسنجی پاسخ راه‌دور در `P03-MANIFEST-CODE-011B` تکمیل شد (`RemoteFeatureManifestClientTest`: **۷/۷ پاس**، کامپایل JVM/JS: `exit 0`). QA تعاملی روی محیط واقعی WordPress/PWA همچنان در `P03-QA-MANUAL-027` ردیابی می‌شود. [شواهد](../evidence/P03-MANIFEST-CODE-011/summary-20261227.md)

[شواهد بازبینی جاری](../evidence/P02-P03-STATUS-AUDIT-20261226/summary.md). رکورد زیر سابقهٔ ارزیابی قبلی است.

- Started at: 2026-08-26T17:08:00+03:30
- Completed at: 2026-08-26T21:10:00+03:30
- Changed files: پیاده‌سازی در کارت‌های `P03-MANIFEST-CODE-011A` تا `P03-MANIFEST-CODE-011E`؛ این کارت فقط به‌عنوان parent split‌شده به‌روزرسانی شد.
- Commands and exit codes: `.\gradlew.bat :core:navigation:jvmTest :core:config:capabilities:jvmTest :composeApp:compileKotlinJvm :composeApp:compileKotlinJs`، exit code 0؛ مشکل `Unable to establish loopback connection` با مسیر موقت قابل‌تنظیم حل شد.
- Manual tester/date/result: اجرای AI در محیط مرورگر داخلی در 2026-08-26 انجام شد؛ QA واقعی در کارت `P03-QA-MANUAL-020` به‌دلیل عدم دسترسی Settings و نبود build deploy‌شده کامل نشد.
- Evidence paths: `docs/evidence/P03-MANIFEST-CODE-011/summary.md` و Evidence زیرتسک‌های 011A تا 011E.
- Remaining risks/blockers: تأیید کامل toggle/stale/deep-link/process-restart روی build deploy‌شده هنوز در `P03-QA-MANUAL-020` باقی است.
- Final status: DONE
