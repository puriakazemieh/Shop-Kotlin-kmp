<div dir="rtl" align="right">

# شواهد ارزیابی مجدد `P02-CORE-CODE-015`

- **تاریخ:** ۲۰۲۶-۱۲-۲۷
- **مبنای سورس:** شاخهٔ `develop`، کامیت پایه `a39ded59` (به‌همراه تغییر محلی `P02-CORE-CODE-015A`)
- **محیط:** Windows، Node.js، Gradle `8.14.3`
- **وضعیت نهایی:** `DONE`

## ارزیابی دو زیرکارت

1. **`P02-CORE-CODE-015A` (`DONE`):** تسک `architectureCheck` در `architecture-check.gradle.kts` به وظایف `check`، `lint`، `test` و `assembleDebug` در `subprojects` متصل شد و گام صریح `Run Architecture Check` در `.github/workflows/pr-gate.yml` اضافه شد. آزمون منفی روی `:androidApp:assembleDebug` با تزریق `:feature:profile -> :feature:cart` خروج `1` و آزمون مثبت همان مسیر بدون تزریق خروج `0` با حفظ ۴ استثنای مصوب داشت. [شواهد 015A](../P02-CORE-CODE-015A/summary.md)
2. **`P02-CORE-CODE-015B` (`DONE`):** بازآزمایی مستقیم با `node tools/architecture/verify_feature_inversion.cjs` روی درخت کاری فعلی با خروج `0` پاس شد. [شواهد 015B](../P02-CORE-CODE-015B/summary.md)

## خروجی اجرای بازتأیید

| دستور | کد خروج | نتیجه |
| --- | --- | --- |
| `node tools/architecture/verify_feature_inversion.cjs` | `0` | هر ۴ کنترل پاس شدند: وابستگی‌های `build.gradle.kts` در Profile و تمام زیرماژول‌های Admin برابر `0`، بررسی import در ۳۳ فایل Kotlin برابر `0` نشت، تسک Gradle `architectureCheck` پاس، و `:core:navigation:jvmTest` (`FeatureDependencyInversionTest`) پاس. |

## محدودیت‌ها

- چهار استثنای مصوب تاریخی معماری همچنان در `architecture-check.gradle.kts` حفظ شده‌اند و مطابق سیاست پروژه در `P09-QA-GATE-018` پیگیری می‌شوند.
- اجرای واقعی GitHub Actions برای تغییر `pr-gate.yml` پس از push روی PR بعدی ثبت خواهد شد.

</div>
