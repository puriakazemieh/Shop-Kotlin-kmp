# شواهد `P03-SECURITY-CODE-006` — جداسازی `token/cache namespace` و پاک‌سازی در تغییر `tenant`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت پایه (`HEAD`):** `f0cb59756cd382b78f97e311bb1be3b4d4c28ed3`
- **اندازهٔ تعیین‌شده:** **`M`** (`core/data` + تست‌های JVM/JS)

## ۱. تغییرات اعمال‌شده

1. [TokenManager.kt](../../../core/data/src/commonMain/kotlin/com/kazemieh/data/local/TokenManager.kt):
   - افزودن پارامتر اختیاری و سازگار عقب‌رو `onNamespaceChanged: ((previous, next) -> Unit)? = null` و متد `currentNamespace()`.
   - در `switchNamespace(next)`: در صورت تغییر `fingerprint`، ابتدا `clearTokens()` اجرا می‌شود، سپس `namespace` به‌روزرسانی می‌گردد، سپس `onNamespaceChanged?.invoke(previous, next)` برای ابطال کش خصوصی namespace قبلی اجرا می‌شود و در نهایت `notifyTokenExpired()` برای خروج اجباری از نشست (`logout`) فراخوانی می‌گردد. تغییر به همان namespace فعلی (`fingerprint` برابر) بدون هیچ اثر (`false`) است.
2. [dataModule.kt](../../../core/data/src/commonMain/kotlin/com/kazemieh/data/di/dataModule.kt):
   - اتصال `onNamespaceChanged` به `getOrNull<InMemoryLastKnownGoodManifestCache>()?.invalidate(previous)` هنگام ساخت `TokenManager` در Koin.
3. تست‌های واحد:
   - [TokenSettingsSecurityTest.kt (jvmTest)](../../../core/data/src/jvmTest/kotlin/com/kazemieh/data/local/TokenSettingsSecurityTest.kt): افزودن تست `switchingTenantPurgesPreviousPrivateCacheClearsTokensAndTriggersLogout` (بررسی no-op روی همان tenant، پاک‌شدن توکن‌های `tenant-a`، ابطال کش خصوصی `tenant-a` بدون دست‌زدن به `tenant-b`، فراخوانی `logoutCount` و زنده نشدن توکن قبلی پس از بازگشت به `tenant-a`).
   - [TokenSettingsSecurityTest.kt (jsTest)](../../../core/data/src/jsTest/kotlin/com/kazemieh/data/local/TokenSettingsSecurityTest.kt): افزودن بررسی `purgedPrevious` و `logoutCount` هنگام `switchNamespace`.

## ۲. فرمان‌ها و نتایج واقعی اجراشده

- **فرمان:**
  `.\gradlew.bat :core:data:jvmTest :core:config:capabilities:jvmTest :core:data:compileTestKotlinJs :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --no-daemon --stacktrace`
- **کد خروج:** **`0`** — `BUILD SUCCESSFUL in 1m 21s` (`295 actionable tasks: 151 executed, 144 up-to-date`)
- **نتایج JUnit XML (`core/data/build/test-results/jvmTest/`):**
  - `com.kazemieh.data.local.TokenSettingsSecurityTest`: **`tests=2 failures=0 errors=0 skipped=0`**
  - `AcademyOperationalGuardTest`: `tests=5 failures=0`
  - `ClinicOperationalGuardTest`: `tests=5 failures=0`
  - `CommerceOperationalGuardTest`: `tests=5 failures=0`
  - `PsychTestOperationalGuardTest`: `tests=4 failures=0`
  - **جمع کل `core:data:jvmTest`:** **`21 passed, 0 failed, 0 errors, 0 skipped`**

## ۳. محدودیت‌ها / اقدام باقی‌مانده

- این آزمون‌ها رفتار لایهٔ `TokenManager` و ابطال کش `InMemoryLastKnownGoodManifestCache` را در JVM و کامپایل JS اثبات کردند. اجرای مرورگر/UI زنده روی `core:data:jsBrowserTest` و اتصال تمام کش‌های اختیاری آیندهٔ مخزن به purger مشترک می‌تواند در مراحل بعدی QA ادامه یابد.
- تغییرات ازپیش‌موجود کاربر در مخزن بدون دست‌کاری حفظ شدند.
