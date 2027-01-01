# P15-SPRING-API-004 — قرارداد مشترک API Spring و WordPress با parity واقعی

## Prompt اجرای همین Task

```text
نقش تو Implementer و Verifier این Task است.

Repository:
D:\Android\AndroidStudioProjects\kmp-shop

Master checklist:
docs/tasks.md#acceptance

Source audit:
D:\Android\AndroidStudioProjects\kmp-shop\docs\PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md

Task ID:
P15-SPRING-API-004

قبل از تغییر:
1. AGENTS.md و هر دستور ارجاع‌شده‌ای که واقعاً وجود دارد را بخوان.
2. Task، dependency، scope، acceptance و source reference را کامل بخوان.
3. git status را بررسی و تغییرات موجود کاربر را حفظ کن.
4. baseline test مشخص‌شده را اجرا کن.
5. اگر Task بزرگ‌تر از M یا مبهم است، اجرا نکن؛ آن را به Taskهای کوچک‌تر پیشنهاد بده.

قواعد:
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

شرایط توقف:
- تداخل با تغییرات حل‌نشده کاربر
- نبود credential/contract/تصمیم ضروری
- نیاز به عملیات مخرب یا Production
- baseline failure مرتبط
- نیاز به تغییر contract خارج از Scope

پاسخ نهایی: Outcome،Changed files،Automated tests،Manual test status،Acceptance Criteria،Evidence paths،Checklist status change،Remaining risks/blockers و Rollback instructions.
```

- Status: TODO
- Phase/Area/Type: P15 / SPRING / API
- Priority/Risk/Size: P0/HIGH / XL (تقسیم‌شده)
- Owner: BOTH
- Completion authority: BOTH
- Depends on: P15-SPRING-ADR-003, P15-SPRING-API-004D
- Blocks: P15-SPRING-CODE-005
- Requirement source: Master checklist row P15-SPRING-API-004 و Source audit بخش SPRING
- مرجع تغییر دامنه: [تعریف محصولات مستقل](../INDEPENDENT_PRODUCTS_SPEC_FA.md) و [ADR-006](../architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md)؛ برای همین قابلیت و کار باقی‌مانده.

## زیرکارهای ترتیبی

1. [P15-SPRING-API-004A](P15-SPRING-API-004A.md) اختلاف شکل status را طبق قرارداد موجود اصلاح می‌کند. این اصلاح به مدل میزبانی یا تصمیم تجاری وابسته نیست.
2. [P15-SPRING-API-004B](P15-SPRING-API-004B.md) هویت، manifest و محتوای عمومی را مقایسه می‌کند.
3. [P15-SPRING-API-004C](P15-SPRING-API-004C.md) مقایسهٔ فروشگاه، سفارش و پرداخت را انجام می‌دهد.
4. [P15-SPRING-API-004D](P15-SPRING-API-004D.md) مقایسهٔ آموزش، کلینیک و مدیریت را کامل می‌کند. پذیرش یکپارچه در کارت مادر است.

## هدف قابل اندازه‌گیری
OpenAPI و contract diff برای عملیات اعلام‌شده KMP با WordPress Shared Core تهیه شود؛ Theme-only/Plugin-only/both سه mode یک provider WordPress باشند. این diff باید route/method، schema موفق و خطا، status HTTP عددی، `errorCode` ثابت، paging، idempotency، authentication و capability denial را مقایسه کند. mismatch نباید با fallback UI یا fixture سبز پنهان شود.

## خروجی مورد انتظار
endpoint/schema/auth/error/paging/idempotency و capability version یکسان؛ stub یا endpoint غایب به‌عنوان parity تولیدی پذیرفته نشود. برای هر اختلاف، خروجی باید owner و کارت اصلاح داشته باشد. نمونهٔ الزامیِ این بازبینی: WordPress عدد `status` و Spring مقدار enum/متنی برای status نفرستند؛ parser KMP در هر دو حالت transition `errorCode` را حفظ کند و تنها پس از migration، canonical numeric contract را enforce نماید.

## خارج از محدوده
- هر Feature،provider،platform یا refactor خارج از همین Task ID.
- deploy/publish،پرداخت واقعی،تغییر Production و تغییر داده مشتری.

## Preconditions
- Status باید READY باشد؛ TODO مجوز اجرا نیست.
- Dependencyها: P15-SPRING-ADR-003, P15-SPRING-API-004D
- git status و baseline پیش از تغییر ثبت شوند.

## Allowed files/directories
- D:/Android/AndroidStudioProjects/ShopServer/Shop/**
- docs/**
- تغییر کلاینت فقط در کارت مستقل؛ قرارداد کلاینت/WordPress در این کارت خواندنی است.

## Forbidden actions
- حذف/overwrite تغییرات کاربر،git reset/checkout،ارتقای dependency یا تغییر contract خارج Scope.
- ثبت credential،داده واقعی مشتری یا داده سلامت در repo/Evidence.
- عملیات Production یا migration تخریبی.

## مراحل پیاده‌سازی
1. مرجع محصولات مستقل، ADR-006 و ردیف Master مربوط را همراه dependencyهای همین کارت بخوان.
2. baseline و مسیر فعلی همین قابلیت را ثبت کن؛ موضوع خارج از Scope یا بزرگ‌تر از M را قبل از اجرا به child Task محدود تقسیم کن.
3. تغییر محدود این کارت را در مسیرهای مجاز پیاده یا آزمون کن: OpenAPI و contract diff برای عملیات اعلام‌شده KMP با WordPress Shared Core تهیه شود؛ Theme-only/Plugin-only/both سه mode یک provider WordPress باشند.
4. معیار اختصاصی را با Evidence قابل بازتولید بررسی کن: endpoint/schema/auth/error/paging/idempotency و capability version یکسان؛ stub یا endpoint غایب به‌عنوان parity تولیدی پذیرفته نشود.
5. گزارش را با artifact/SKU/backend/host مرتبط ثبت کن؛ کار UI/network/migration تا تأیید انسانی AWAITING_MANUAL_QA بماند؛ به کارت بعدی نرو.

## Automated tests با command و expected result
- Command: در D:\Android\AndroidStudioProjects\ShopServer\Shop، taskهای Gradle را کشف و test محدود به Scope را اجرا کن.
- Expected: test profile مستقل از PostgreSQL محلی و exit code 0.
- معیار اختصاصی: endpoint/schema/auth/error/paging/idempotency و capability version یکسان؛ stub یا endpoint غایب به‌عنوان parity تولیدی پذیرفته نشود.

## Manual tests با environment/data/steps/expected
- کجا: Spring staging مستقل و کلاینت متصل به API واقعی آن.
- چگونه: بدون نصب WordPress، سناریوی کارت را با tenant و داده synthetic اجرا کن؛ درخواست مجاز و غیرمجاز و feature خاموش را مقایسه کن و نتیجه API/DB را با قرارداد بسنج.
- معیار موفقیت: endpoint/schema/auth/error/paging/idempotency و capability version یکسان؛ stub یا endpoint غایب به‌عنوان parity تولیدی پذیرفته نشود.
- tester، تاریخ، environment، fingerprint و نتیجه هر مرحله همراه screenshot/report داده‌زدایی‌شده ثبت شود.
- تا تأیید انسانی برای تغییر UI/network/migration وضعیت AWAITING_MANUAL_QA بماند؛ QA اجرا‌نشده PASS نشود.

## Acceptance Criteria
- [ ] endpoint/schema/auth/error/paging/idempotency و capability version یکسان؛ stub یا endpoint غایب به‌عنوان parity تولیدی پذیرفته نشود.
- [ ] Scope خارج از Allowed files/directories گسترش نیافته است.
- [ ] تست خودکار/بازبینی لازم واقعاً اجرا و نتیجه ثبت شده است.
- [ ] اگر تست دستی لازم است،Evidence انسانی ثبت شده یا Status برابر AWAITING_MANUAL_QA است.

## Security/Privacy/Migration checks
- Secret،Token،PII،PHI یا داده مشتری در source،log و Evidence ثبت نشود.
- برای API/write path،authorization و ownership بررسی شود.
- برای migration،forward fix/rollback و backup بررسی شود.

## Evidence
- مسیر: docs/evidence/P15-SPRING-API-004/
- baseline commit/build،command/cwd/exit code،test report،screenshot redacted و reviewer را ثبت کن.

## Rollback
- روش بازگشت کم‌خطر یا forward-fix پیش از تغییر ثبت شود.
- Migration/Payment/Secret/Health بدون backup و تأیید انسانی DONE نمی‌شود.

## Completion record
- Started at:
- Completed at:
- Changed files:
- Commands and exit codes:
- Manual tester/date/result:
- Evidence paths:
- Remaining risks/blockers:
- Final status: TODO | CODE_COMPLETE | AWAITING_MANUAL_QA | IN_REVIEW | DONE | BLOCKED
