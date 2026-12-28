<div dir="rtl" align="right">

# اعتبارسنجی Manifest در Android و Desktop/JVM

۲۸ دسامبر ۲۰۲۶ · شاخهٔ `feature` · مبنا `7a7673a7`. کارت `029C` پیش‌نیاز مستقیم بود و پیش از شروع `029D` در کامیت جدا ثبت شد. [شواهد 029C](../P03-MANIFEST-CODE-029C/summary.md)

Android از `Ed25519Verify` در Tink Android `1.8.0`، نسخهٔ از قبل قفل‌شده در runtime اپ، استفاده می‌کند. Desktop امضا را با `KeyFactory` و `Signature` در JCA بررسی می‌کند و بیلد بسته‌بندی‌شده، ماژول `jdk.crypto.ec` را برای provider لازم دارد. در هر دو هدف، نقطهٔ ورود اپ، verifier را پیش از ساخت کلاینت Manifest در Koin ثبت می‌کند. [Tink](https://developers.google.com/tink/supported-key-types) · [JCA در Java 17](https://docs.oracle.com/en/java/javase/17/security/oracle-providers.html) · [قالب کلید عمومی Ed25519](https://www.rfc-editor.org/rfc/rfc8410.html)

ورودی اختیاری بیلد `-PcarmillaManifestTrustFile=<path>` رکورد JSON دارای `backendProfile`، `tenantId`، `origin`، `keySetVersion` و نگاشت `keys` است. فقط pinهای خام ۳۲ بایتی Base64URL بدون padding پذیرفته می‌شوند. رشتهٔ خالی یا نبود فیلدهای لازم در رکورد انتخاب‌شده خطای بیلد است. بیلدهای فعلی بدون این ورودی در حالت سازگاری اجرا می‌شوند. pin آزمایش در حافظهٔ فرایند fixture تولید می‌شود و هیچ کلید خصوصی در فایل‌های آزمون یا بیلد ذخیره نمی‌شود.

## روش اجرا

سرور loopback ساختار نمونهٔ WordPress در `029A` را با tenant بیلد و زمان جاری بازتولید می‌کند و برای همان اجرای آزمایش یک جفت‌کلید موقت می‌سازد. سه حالت HTTP `200` شامل پاسخ معتبر، پاسخ فاقد `integrity` و پاسخ تغییر‌کرده پس از امضاست. اسکریپت وضعیت امضای هر پاسخ را مستقل از اپ بررسی و نتیجه را در stdout ثبت می‌کند. [سرور fixture](serve-fixture.cjs)

```powershell
node docs/evidence/P03-MANIFEST-CODE-029D/serve-fixture.cjs .artifacts/P03-MANIFEST-CODE-029D
```

در حالی‌که سرور اجراست، از ترمینال دیگری بیلدها را بسازید.

```powershell
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain `
  '-Pkotlin.compiler.execution.strategy=in-process' `
  '-PcarmillaManifestTrustFile=.artifacts/P03-MANIFEST-CODE-029D/trust.json' `
  '-PcarmillaApiBase=http://127.0.0.1:18731' `
  '-PcarmillaApplicationId=com.kazemieh.shop.qa029d' `
  :androidApp:assembleWordpressDebug
```

بسته‌بندی `createDistributable` در محیط آفلاین در WiX و وابستگی بررسی JDK افزونهٔ Compose متوقف شد. برای پذیرش Desktop همان برنامهٔ Gradle را به شکل JAR ویندوز ساختیم و با `jpackage` در JDK 17، تصویر اجرایی Windows را با runtime همراه تولید کردیم. [بسته‌بندی Compose](https://kotlinlang.org/docs/multiplatform/compose-native-distribution.html) · [تولید app-image در JDK 17](https://docs.oracle.com/en/java/javase/17/jpackage/packaging-overview.html)

```powershell
./gradlew.bat --offline --no-daemon --max-workers=2 --console=plain `
  '-Pkotlin.compiler.execution.strategy=in-process' `
  '-PcarmillaManifestTrustFile=.artifacts/P03-MANIFEST-CODE-029D/trust.json' `
  :composeApp:jvmTest --tests '*ManifestSigningBootstrapTest' :composeApp:packageUberJarForCurrentOS

$work = '.artifacts/P03-MANIFEST-CODE-029D'
New-Item -ItemType Directory -Force "$work/desktop-input", "$work/desktop-app-image" | Out-Null
$desktopJar = Get-ChildItem composeApp/build/compose/jars -Filter '*windows*.jar' -File
Copy-Item $desktopJar.FullName "$work/desktop-input/composeApp.jar"
jpackage --type app-image --input "$work/desktop-input" --dest "$work/desktop-app-image" `
  --name com.kazemieh.shop --main-jar composeApp.jar --main-class com.kazemieh.shop.MainKt `
  --app-version 1.0.0 --add-modules 'java.se,jdk.crypto.ec,jdk.unsupported,jdk.charsets'
```

در هر شبیه‌ساز بوت‌شده، اسکریپت APK را نصب می‌کند، `adb reverse` را برای endpoint محلی وصل می‌کند و پس از هر راه‌اندازی واقعی، حالت امن را از UI می‌خواند. [اسکریپت آزمون Android](verify-android.ps1)

```powershell
pwsh -File docs/evidence/P03-MANIFEST-CODE-029D/verify-android.ps1 `
  -Adb D:/Android/sdk/platform-tools/adb.exe -Serial '<emulator-serial>' `
  -Apk androidApp/build/outputs/apk/wordpress/debug/androidApp-wordpress-debug.apk `
  -FixtureDirectory .artifacts/P03-MANIFEST-CODE-029D
```

برای اجرای Desktop روی endpoint آزمایشی، مقدار `mode.txt` را به‌ترتیب `valid`، `unsigned` و `invalid` قرار دهید و برای هر حالت برنامه را دوباره اجرا کنید. در رابط عادی، پیام حالت امن نمایش داده نمی‌شود. برای دو پاسخ ردشده، همان پیام باید در بالای برنامه ظاهر شود.

```powershell
$work = '.artifacts/P03-MANIFEST-CODE-029D'
Set-Content "$work/mode.txt" valid -Encoding ascii
$env:JAVA_TOOL_OPTIONS = '-Dcarmilla.debug.logging=true -Dapi=http://127.0.0.1:18731'
& "$work/desktop-app-image/com.kazemieh.shop/com.kazemieh.shop.exe"
```

## نتیجهٔ اجرا

APK آزمایشی `com.kazemieh.shop.qa029d` با `minSdk=24` و `targetSdk=36` ساخته شد. اثر انگشت SHA-256 آن `03807EBEA9914051AD9C81077B437900324CFD16E15C6681243B28B1B6C67EFD` است.

در API 24 (Android 7.0، تصویر AOSP x86_64، بیلد `NYC/4174735`)، هر سه سناریو در بازآزمایی با همان APK پاس شدند. پاسخ معتبر وارد رابط عادی شد. در دو پاسخ فاقد امضا و دست‌کاری‌شده، پیام حالت امن در UI ظاهر شد. اولین اجرا بلافاصله پس از آماده‌شدن سیستم‌عامل، با وجود HTTP `200` معتبر، حالت امن را نمایش داد. علت دقیق آن اجرا ثبت نشد و بازآزمایی پس از پایدار شدن شبیه‌ساز انجام شد.

در API 31 (Android 12، تصویر AOSP x86_64، بیلد `SE1A.220826.006.A1/10064458`) هر سه سناریو با همان APK در اولین اجرای ماتریس پاس شدند. خروجی HTTP و وضعیت قابل مشاهدهٔ رابط برای هر راه‌اندازی در [گزارش آزمون](verification.txt) ثبت شده است.

پنج آزمون JUnit مسیر bootstrap با verifier واقعی Desktop پاس شدند. تصویر اجرایی Windows از JAR ساخته‌شده با Gradle تولید شد و runtime همراه آن `jdk.crypto.ec` و Java `17.0.17` داشت. خود فایل اجرایی روی Windows 11 Enterprise LTSC، بیلد `26100`، سه بار از ابتدا اجرا شد. [خروجی ساخت و اثر انگشت فایل‌ها](verification.txt)

| پاسخ fixture | مشاهده در بیلد اجرایی Desktop |
| --- | --- |
| امضای معتبر | رابط عادی بار شد و سبد خرید در منو در دسترس بود. [تصویر](desktop-valid.jpg) |
| فاقد `integrity` | رابط پیام حالت امن را نمایش داد و سبد خرید از منو حذف شد. [تصویر](desktop-unsigned.jpg) |
| دست‌کاری‌شده پس از امضا | رابط پیام حالت امن را نمایش داد و سبد خرید از منو حذف شد. [تصویر](desktop-invalid.jpg) |

سرور آزمایشی فقط endpoint مانیفست را فراهم می‌کند و درخواست دیگر صفحهٔ خانه را با `404` پاسخ می‌دهد. خطای محتوای صفحهٔ خانه در تصویر حالت معتبر مربوط به همین درخواست است. شواهد این کارت bootstrap امضا را روی Android و Desktop پوشش می‌دهند. ماتریس WordPress در `029G` بررسی می‌شود.

</div>
