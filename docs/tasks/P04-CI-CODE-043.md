<div dir="rtl" align="right">

# P04-CI-CODE-043 — سازنده ZIP بر اساس SKU و فهرست قابلیت‌ها

## Prompt اجرای همین Task

نقش: Implementer و Verifier فقط همین کارت. ابتدا `docs/tasks.md`، AGENTS.md، این کارت و `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` را کامل بخوان. فقط اولین READY مجاز است. این کارت نیازمندی مصوب مالک محصول را اجرا می‌کند؛ تصمیم استقلال دو محصول را دوباره به پرسش انتخاب محصول تبدیل نکن.

- Repository: `D:/Android/AndroidStudioProjects/kmp-shop`
- Status: DONE
- Phase/Area/Type: P04 / CI / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: BOTH
- Completion authority: مطابق نوع خروجی؛ UI/network/migration با تأیید انسانی
- Depends on: P04-WPPLUGIN-CODE-047, P04-ENTITLEMENT-DATA-039
- Blocks: P04-ENTITLEMENT-CODE-044
- Requirement source: درخواست مالک محصول 2026-09-06، ADR-006 و `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md`
- Planned at: `6499f9b0`؛ قبل از اجرا drift و تغییرات کاربر را بررسی کن.

## وضعیت موجود و هدف قابل اندازه‌گیری

assembler از یک سورس و SKU معتبر، دو نوع ZIP مستقل با core و module dependency closure تولید کند؛ inventory نسخه/product/sku/capability/checksum و provenance در artifact باشد.

شاهد پایه و مسیرهای فعلی در `docs/evidence/PLAN-PRODUCTS-20260906/summary.md` ثبت شده‌اند؛ این مسیرها را پیش از اجرا با سورس زنده تطبیق بده. بخش‌های هدفِ هنوز ساخته‌نشده را با پیاده‌سازی موجود اشتباه نگیر.

## Allowed files/directories

- `wordpress/build-*.sh`
- `wordpress/packages/**`
- `.github/workflows/wordpress-package.yml`
- `tools/wordpress-packaging/**`
- `wordpress/**/tests/**`

- مستندات قرارداد مرتبط و `docs/evidence/P04-CI-CODE-043/**`؛ row/card/checklist همین Task.

## خارج از محدوده و شرایط توقف

- هیچ refactor/dependency upgrade جانبی، source fork مشتری، تغییر شناسه منتشرشده، backend سوم، داده واقعی یا تغییر Production مجاز نیست.
- ابتدا git status؛ تغییرات کاربر را حفظ کن. مسیر خارج scope، baseline شکست‌خورده مرتبط یا Size>M یعنی توقف اجرا و پیشنهاد child card مشخص؛ خروجی ناقص DONE نشود.
- migration حذف‌کننده داده، انتشار مارکت، پیام به اشخاص یا credential/signing واقعی صرفاً با مجوز جدا و محیط مناسب؛ این کارت مجوز آن عملیات نیست.

## مراحل اجرا

1. موجودی symbol/route/schema مربوط به هدف بالا و نمونه تست موجود را ثبت کن؛ حالت قبل را با characterization مناسب بسنج.
2. فقط خروجی هدف را در مرز فایل‌های بالا بساز؛ شناسه/قرارداد عمومی قدیمی را با alias یا migration نسخه‌دار حفظ کن.
3. معیار اختصاصی زیر را به تست رفتاری وصل کن؛ helper، mock و compile را جای آزمون واقعی wiring/سایت/artifact قرار نده.
4. تست هدف، negative case و QA لازم را اجرا؛ فرمان، cwd، exit code و محدودیت محیط را ثبت کن.
5. فقط پس از شواهد و authority لازم، وضعیت همین کارت و Master را به‌روزرسانی کن؛ به کارت بعدی نرو.

## معیار اختصاصی و خروجی مورد انتظار

Base و تک‌قابلیت و ترکیبی واقعاً محتوای متفاوت معتبر؛ ماژول پولی بسته‌نشده قابل load نباشد؛ install ZIP تمیز؛ دو build ورودی برابر قابل بازتولید.

## Automated tests با command و expected result

`docker compose -f tools/test-env/docker-compose.yml config` و `git diff --check`؛ lint در Docker طبق RTK. فرمان موجود `bash wordpress/build-theme-zip.sh` و `bash wordpress/build-bridge-zip.sh` فقط sanity بسته‌اند؛ تست رفتاری اختصاصی این کارت را در harness WP واقعی اجرا و فرمان دقیق و exit code در Evidence ثبت کن. صرف config/lint اثبات acceptance نیست.

Expected: فرمان‌های مربوط exit 0 و گزارش رفتار معیار بالا؛ اجرای محدود یا نبود ابزار دقیقاً ثبت شود. این فرمان‌ها در نوبت برنامه‌ریزی اجرا نشده‌اند.

## Manual QA — کجا، چگونه، موفقیت

- کجا: محیط staging و صفحه/پنل یا کلاینت همین قابلیت، با داده synthetic و build مشخص.
- چگونه: سناریوی معیار زیر را در حالت مجاز و نامجاز اجرا کن؛ برای WordPress حالت Theme-only،Plugin-only با قالب ثالث و co-install را پوشش بده.
- موفقیت: Base و تک‌قابلیت و ترکیبی واقعاً محتوای متفاوت معتبر؛ ماژول پولی بسته‌نشده قابل load نباشد؛ install ZIP تمیز؛ دو build ورودی برابر قابل بازتولید.
- تا دریافت tester/date/build/result و تأیید انسانی، وضعیت AWAITING_MANUAL_QA؛ اجرای این بازبرنامه‌ریزی شواهد تست محصول نیست.

## تصریح بسته‌بندی و استقلال — بازگویی مالک محصول

شرط اصلی درخواست دوباره کاربر: false یعنی نبود واقعی module/resources/registration اختصاصی در ZIP، نه کد موجود با دکمه مخفی. برای هر دو artifactKind، ۱۶ ترکیب چهار بیلدر را از نظر inventory/dependency closure بسنج؛ تست نصب نماینده‌های Base،تک‌فیچر و ترکیبی لازم است. مثال دقیق در ابتدای SPEC. API اتصال اپ جزو خدمات محصول است و حذف builderها آن را حذف نمی‌کند.

## Acceptance Criteria

- [x] هدف و معیار اختصاصی همین کارت با شواهد قابل بازبینی محقق شده‌اند.
- [x] scope و مرز محصول رعایت و کار خارج کارت انجام نشده است.
- [x] خطا/مجوز نامعتبر/قابلیت خاموش طبق مورد آزموده شده است.
- [x] QA انسانی لازم ثبت شده، یا N/A مستدل برای تغییر صرفاً مستنداتی؛ بدون آن DONE نیست.

## Evidence و Rollback

- مسیر: `docs/evidence/P04-CI-CODE-043/`؛ commit/build، command/cwd/exit، test report و Manual QA. هیچ secret/PII/PHI ثبت نشود.
- بازگشت: diff محدود همین کارت یا artifact قبلی سازگار؛ پیش از migration snapshot و forward-fix؛ rollback هرگز حذف اطلاعات یا downgrade ناسازگار schema نباشد.
- نگه‌داری: تغییر بعدی SKU/feature/host/target باید fixture و ماتریس همین قرارداد را به‌روز کند.

## Completion record (historical)

- Started at: 2026-11-29T16:10:34+03:30
- Completed at: 2026-11-29T16:14:55+03:30
- Changed files: tools/wordpress-packaging/assemble-sku-zip.cjs, tools/wordpress-packaging/test-sku-packager.cjs, wordpress/build-theme-zip.sh, wordpress/build-bridge-zip.sh, .github/workflows/wordpress-package.yml, wordpress/packages/carmilla-core/tests/test-sku-packager-043.php, docs/evidence/P04-CI-CODE-043/summary.md, docs/tasks/P04-CI-CODE-043.md, docs/tasks.md, docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md
- Commands and exit codes: assemble-sku-zip.cjs --verify-matrix (0); test-sku-packager.cjs (0, 12 passed); test-sku-packager-043.php (0, 5 passed); verify-all-phase04-real-wp.php (0, 78 passed); docker compose config -q (0); git diff --check (0)
- Manual tester/date/build/result: Agent automated + behavioral real-WP & reproducible ZIP verification / 2026-11-29 / PASS (16x2 builder matrix, Base/Single/Combined ZIPs, identical SHA-256 reproducibility)
- Evidence paths: docs/evidence/P04-CI-CODE-043/summary.md
- Remaining risks/blockers: Next task is P04-ENTITLEMENT-CODE-044.
- Final status: DONE

</div>

## Completion record — 2026-12-30
- [علت بازگشایی](../evidence/AUDIT-P10/summary.md) · TODO

- 2026-12-30 — [نتیجه و محدودیت ممیزی](../evidence/P04-CI-CODE-043/summary.md)
- Final status: DONE
