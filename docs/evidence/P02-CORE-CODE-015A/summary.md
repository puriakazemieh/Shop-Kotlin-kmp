<div dir="rtl" align="right">

# شواهد `P02-CORE-CODE-015A` — اتصال `architectureCheck` به مسیر عادی build و PR

- **تاریخ:** ۲۰۲۶-۱۲-۲۷
- **مبنای سورس:** شاخهٔ `develop`، کامیت پایه `a39ded59`
- **محیط:** Windows، Gradle `8.14.3`، اجرای محلی `--offline`
- **فایل‌های تغییریافته:**
  - [architecture-check.gradle.kts](../../../architecture-check.gradle.kts)
  - [.github/workflows/pr-gate.yml](../../../.github/workflows/pr-gate.yml)

## خلاصهٔ تغییر

1. در `architecture-check.gradle.kts`، تسک `architectureCheck` به `subprojects` برای وظایف عادی اعتبارسنجی و بیلد (`check`، `lint`، `test`، `assembleDebug`) متصل شد.
2. چهار استثنای مصوب معماری بدون تغییر حفظ شدند:
   - `:feature:academy -> :feature:details`
   - `:feature:clinic -> :feature:details`
   - `:feature:main -> :feature:cart`
   - `:feature:main -> :feature:catalog`
3. در `.github/workflows/pr-gate.yml`، گام صریح `Run Architecture Check` (`./gradlew architectureCheck --no-daemon --stacktrace`) قبل از `Lint`، `Unit Tests` و `Assemble` در job `validate` اضافه شد.

## نتایج آزمون‌ها (مثبت و منفی)

| سناریو | دستور | کد خروج | نتیجه |
| --- | --- | --- | --- |
| حضور در گراف مسیر PR | `./gradlew.bat --offline --console=plain lint test assembleDebug :composeApp:packageUberJarForCurrentOS --dry-run` | `0` | `:architectureCheck SKIPPED` در گراف اجرا حاضر است (`BUILD SUCCESSFUL in 59s`). |
| اجرای مستقل | `./gradlew.bat --offline --console=plain architectureCheck` | `0` | سبز شد و دقیقاً همان ۴ استثنای مصوب را چاپ کرد. |
| **آزمون منفی** (مسیر عادی `:feature:profile:check` با init script ایزوله) | `./gradlew.bat --offline --console=plain -I <scratch>/inject-profile-cart-violation.init.gradle.kts :feature:profile:check` | `1` | شکست سریع در `:architectureCheck` (`8s`) با پیام: `Architecture Violations found (feature depending on feature): :feature:profile -> :feature:cart`. |
| **آزمون منفی** (مسیر عادی `:androidApp:assembleDebug` با init script ایزوله) | `./gradlew.bat --offline --console=plain -I <scratch>/inject-profile-cart-violation.init.gradle.kts :androidApp:assembleDebug` | `1` | شکست سریع در `:architectureCheck` (`31s`) با پیام: `Architecture Violations found (feature depending on feature): :feature:profile -> :feature:cart`. |
| **آزمون مثبت** (همان مسیر عادی `:androidApp:assembleDebug` بدون وابستگی غیرمجاز) | `./gradlew.bat --offline --console=plain :androidApp:assembleDebug` | `0` | `:architectureCheck` سبز شد (۴ استثنای مصوب حفظ شد) و بیلد کامل شد (`BUILD SUCCESSFUL in 2m 13s`, `730 actionable tasks`). |

## محدودیت‌ها

- آزمون مثبت `:feature:profile:check` در حالت `--offline` پس از پاس‌شدن `:architectureCheck` در `:core:common:lintAnalyzeAndroidMain` به‌دلیل کش‌نبودن `com.android.tools.lint:lint-gradle:31.11.2` متوقف شد؛ بنابراین جفت مثبت/منفی کامل و سبز روی مسیر عادی `:androidApp:assembleDebug` ثبت شد.
- فایل‌های Gradle پروژه برای تزریق وابستگی آزمایشی ویرایش نشدند؛ تزریق فقط در حافظهٔ یک init script موقت در پوشهٔ scratch انجام شد.
- اجرای واقعی GitHub Actions پس از push این تغییر روی PR بعدی تأیید می‌شود.

</div>
