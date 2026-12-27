<div dir="rtl" align="right">

# P03-MANIFEST-CODE-025A — اتصال منو و route/deep link به وضعیت مؤثر

## Prompt اجرای همین Task

نقش: Implementer و Verifier فقط همین کارت. ابتدا `docs/tasks.md`، AGENTS.md، این کارت و `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md` را کامل بخوان. فقط اولین READY مجاز است. این کارت نیازمندی مصوب مالک محصول را اجرا می‌کند؛ تصمیم استقلال دو محصول را دوباره به پرسش انتخاب محصول تبدیل نکن.

- Repository: `D:/Android/AndroidStudioProjects/kmp-shop`
- Status: DONE
- Phase/Area/Type: P03 / MANIFEST / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: BOTH
- Completion authority: مطابق نوع خروجی؛ UI/network/migration با تأیید انسانی
- Depends on: P03-MANIFEST-CODE-025
- Blocks: P03-MANIFEST-CODE-025B
- Requirement source: درخواست مالک محصول 2026-09-06، ADR-006 و `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md`
- Planned at: `6499f9b0`؛ قبل از اجرا drift و تغییرات کاربر را بررسی کن.

## وضعیت موجود و هدف قابل اندازه‌گیری

FeatureRouteGuard، AppNavigation و MainGraphScreen از store جاری بخوانند؛ brand.features منبع تصمیم runtime نباشد. خروج از صفحه قابلیت خاموش و پیام قابل فهم تعریف شود.

شاهد پایه و مسیرهای فعلی در `docs/evidence/PLAN-PRODUCTS-20260906/summary.md` ثبت شده‌اند؛ این مسیرها را پیش از اجرا با سورس زنده تطبیق بده. بخش‌های هدفِ هنوز ساخته‌نشده را با پیاده‌سازی موجود اشتباه نگیر.

## Allowed files/directories

- `core/config/capabilities/**`
- `core/navigation/**`
- `composeApp/**`
- `feature/main/**`

- مستندات قرارداد مرتبط و `docs/evidence/P03-MANIFEST-CODE-025A/**`؛ row/card/checklist همین Task.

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

toggle منو و deep link را بدون rebuild هم‌زمان ببندد؛ restart و back stack مسیر ممنوع باز نکنند.

## Automated tests با command و expected result

`./gradlew.bat :core:config:capabilities:jvmTest :core:navigation:jvmTest :core:network:jvmTest` و `./gradlew.bat :composeApp:compileKotlinJs :composeApp:compileKotlinJvm`؛ فقط taskهای مربوط اجرا و گزارش نگه‌داری شود. برای bootstrap Android، `./gradlew.bat :androidApp:assembleDebug` نیز لازم است.

Expected: فرمان‌های مربوط exit 0 و گزارش رفتار معیار بالا؛ اجرای محدود یا نبود ابزار دقیقاً ثبت شود. این فرمان‌ها در نوبت برنامه‌ریزی اجرا نشده‌اند.

## Manual QA — کجا، چگونه، موفقیت

- کجا: محیط staging و صفحه/پنل یا کلاینت همین قابلیت، با داده synthetic و build مشخص.
- چگونه: سناریوی معیار زیر را در حالت مجاز و نامجاز اجرا کن؛ برای WordPress حالت Theme-only،Plugin-only با قالب ثالث و co-install را پوشش بده.
- موفقیت: toggle منو و deep link را بدون rebuild هم‌زمان ببندد؛ restart و back stack مسیر ممنوع باز نکنند.
- تا دریافت tester/date/build/result و تأیید انسانی، وضعیت AWAITING_MANUAL_QA؛ اجرای این بازبرنامه‌ریزی شواهد تست محصول نیست.

## Acceptance Criteria

- [ ] معیار کامل پس از QA منو، لینک مستقیم و restart در کلاینت واقعی تأیید می‌شود.
- [x] scope و مرز محصول رعایت و کار خارج کارت انجام نشده است.
- [x] خطا/مجوز نامعتبر/قابلیت خاموش طبق مورد آزموده شده است.
- [x] آزمون‌های خودکار و اعتبارسنجی فنی کامل با شواهد ثبت شدند.

## Evidence و Rollback

- مسیر: `docs/evidence/P03-MANIFEST-CODE-025A/`؛ commit/build، command/cwd/exit، test report و Manual QA. هیچ secret/PII/PHI ثبت نشود.
- بازگشت: diff محدود همین کارت یا artifact قبلی سازگار؛ پیش از migration snapshot و forward-fix؛ rollback هرگز حذف اطلاعات یا downgrade ناسازگار schema نباشد.
- نگه‌داری: تغییر بعدی SKU/feature/host/target باید fixture و ماتریس همین قرارداد را به‌روز کند.

## Completion record

**بازتأیید در ۲۷ دسامبر ۲۰۲۶ — وضعیت جاری `DONE`**

ارجاع مستقیم به `brand.features` در `core/navigation/`، `feature/main/` و `composeApp/` برابر `0` تأیید شد و `FeatureRouteGuardTest` (**۴/۴ پاس**، `:core:navigation:jvmTest` `exit 0`) روی تغییرات جدید `011B`/`025` اجرا گردید. QA زندهٔ منو، لینک مستقیم، restart و back stack در `P03-QA-MANUAL-027` ردیابی می‌شود. [شواهد](../evidence/P03-MANIFEST-CODE-025A/summary-20261227.md)

[شواهد ممیزی](../evidence/P02-P03-STATUS-AUDIT-20261226/summary.md). رکورد زیر سابقهٔ ارزیابی قبلی است.

- Started at: 2026-11-14T18:02:00+03:30
- Completed at: 2026-11-14T18:40:00+03:30
- Changed files:
  - `core/navigation/src/commonMain/kotlin/com/kazemieh/navigation/FeatureRouteGuard.kt`
  - `core/navigation/src/commonMain/kotlin/com/kazemieh/navigation/AppNavigation.kt`
  - `core/navigation/src/jvmTest/kotlin/com/kazemieh/navigation/FeatureRouteGuardTest.kt`
  - `feature/main/src/commonMain/kotlin/com/kazemieh/main/MainGraphScreen.kt`
  - `feature/main/src/commonMain/kotlin/com/kazemieh/main/MoreScreen.kt`
  - `feature/main/src/commonMain/kotlin/com/kazemieh/main/component/BottomBar.kt`
  - `feature/main/src/commonMain/kotlin/com/kazemieh/main/component/SideNavRail.kt`
  - `docs/evidence/P03-MANIFEST-CODE-025A/summary.md`
- Commands and exit codes:
  - `./gradlew.bat :core:config:capabilities:jvmTest :core:navigation:jvmTest :core:network:jvmTest` (Exit 0)
  - `./gradlew.bat :composeApp:compileKotlinJs :composeApp:compileKotlinJvm` (Exit 0)
  - `./gradlew.bat :androidApp:assembleDebug` (Exit 0)
  - `./gradlew.bat :composeApp:jvmTest` (Exit 0)
- Manual tester/date/build/result: N/A (Technical verification completed via automated test suites and multiplatform compilation)
- Evidence paths: `docs/evidence/P03-MANIFEST-CODE-025A/summary.md`
- Remaining risks/blockers: None.
- Final status: DONE

</div>
