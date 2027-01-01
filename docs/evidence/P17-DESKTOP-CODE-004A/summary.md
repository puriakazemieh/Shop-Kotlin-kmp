# P17-DESKTOP-CODE-004A

۲۰۲۷-۰۱-۰۱، Codex، مبنا 8e789e55، macOS 26 arm64، JBR 21.0.11 و Gradle 8.14.3. فقط graphify-out/ خارج از Git بود. آزمون روی SKUهای آزمایشی و بدون حساب یا credential واقعی انجام شد.

## ساخت

از ریشهٔ مخزن و با init محلی بازیابی وابستگی‌های AndroidX شرح‌داده‌شده در شواهد P17 اجرا شد.

```sh
./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict :composeApp:compileKotlinJvm
./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict -PdesktopSku=carmila :composeApp:jvmTest :composeApp:packageDmg :composeApp:compileKotlinJs
./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict -PdesktopSku=academy :composeApp:packageDmg
./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict -PdesktopSku=unknown :composeApp:compileKotlinJvm
```

کامپایل پیش از تغییر و کامپایل توسعه بدون تنظیم SKU پس از تغییر، exit 0. JVM ۳۱ تست با صفر شکست، خطا و skip. کامپایل JS و ساخت DMG دو SKU، exit 0. گزینهٔ SKU ناشناخته با exit 1 و پیام `Unknown desktopSku: 'unknown'` رد شد.

در ساخت نخست، نام فایل academy جدا بود ولی jpackage شناسهٔ macOS را از نام کلاس ورودی گرفت. پس از تنظیم `macOS.bundleID`، ساخت هر دو DMG دوباره اجرا شد. کلاس JVM تولیدشده فقط هنگام تعیین `-PdesktopSku`، SKU را تثبیت می‌کند. مسیر توسعه بدون این ویژگی همچنان `-Dbrand` و `-Dapi` را می‌خواند.

## کنترل بسته و اجرای واقعی

هر DMG با `hdiutil verify` بررسی و با `hdiutil attach -readonly -nobrowse -mountpoint` متصل شد. با `ditto` برنامه در پوشهٔ موقت نصب و تصویر دیسک جدا شد. شناسه و نسخه از `Contents/Info.plist` با PlistBuddy، معماری launcher با `file` و نام SKU در classpath بسته با `javap -c -p com.kazemieh.shop.DesktopPackageConfig` بررسی شد. امضای محلی با `codesign --verify --deep --strict` بررسی شد. فایل اجرایی هر اپ با home موقت و `JAVA_TOOL_OPTIONS="-Duser.home=… -Dbrand=synthetic-invalid-sku -Dapi=invalid://local"` اجرا شد. شروع Koin و ماندن پردازه پس از ۱۲ ثانیه بررسی و پردازه‌های آزمایشی بسته شدند.

| SKU | شناسه | نسخه و معماری | SHA-256 DMG | نتیجه |
|---|---|---|---|---|
| carmila | com.kazemieh.shop | 1.0.0 arm64 | bcb5f64806fe999d89ae51def378b7426eed8008baba485a99e0eb64107f67f3 | PASS |
| academy | com.kazemieh.shop.academy | 1.0.0 arm64 | 893344ea23fd8c280a8f469a13e051236dc0b91c55b959d24d7c06bef78c81f2 | PASS |

فایل‌های موقت با امضای محلی آزموده شدند. آزمون ورود، tenant، ویندوز و لینوکس در B و C مانده است. برای بازگشت revert این commit و ساخت دوبارهٔ بستهٔ محلی کافی است.
