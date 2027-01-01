# بررسی دسکتاپ در ۲۰۲۷/۰۱/۰۱

مبنای پیشنهادی برای بازبینی انسانی همراه [برنامهٔ محصول](../P17-DESKTOP-BIZ-001/summary.md)

| میزبان | بسته و وضعیت |
|---|---|
| macOS 26.6 arm64 | پوشهٔ app محلی ساخته و اجرا شد. امضا، DMG، notarization و نصب تمیز باز است. |
| Windows 11 x64 | MSI در میزبان ویندوز باید ساخته، امضا، نصب و حذف شود. اجرا نشد. |
| Ubuntu 24.04 x64 | DEB در لینوکس باید ساخته، نصب و حذف شود. اجرا نشد. |

در composeApp/build.gradle.kts وابستگی compose.desktop.currentOs و targetFormats به میزبان وابسته‌اند. مسیر JVM از CIO و main.kt از AWT و Desktop.Action.APP_OPEN_URI استفاده می‌کند. قبل از انتشار باید ثبت URI در سیستم، بازگشت پرداخت، ذخیرهٔ امن و رفتار نبود پشتیبانی سیستم بررسی شود. برند پیش‌فرض carmila و تنظیم api جای آزمون دو برند با سرور واقعی را نمی‌گیرد.

در ریشهٔ KMP با INIT مسیر اسکریپت محلی آینهٔ Maven برای Android و کش وابستگی‌ها اجرا شد

```sh
./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict :composeApp:jvmTest --rerun :core:data:jvmTest --rerun :core:navigation:jvmTest --rerun :composeApp:createDistributable --continue
```

اجرای اول در ManifestIntegrationWiringTest خطوط ۳۴۵ و ۶۱۳ دسترسی فهرست درمانگران را با رزرو یکی می‌گرفت. با تطبیق FeatureRouteGuard و تفکیک فاز ۱۴، تست‌ها برای TherapistCatalog با clinic.therapists و MyAppointments با clinic.booking در وضعیت غیرفعال و خرید مستقل شدند. منطق محصول تغییر نکرد. نتیجهٔ اجرای دوم ۲۵۱ کار Gradle موفق و در XML به ترتیب ۲۸، ۲۴ و ۲۳ تست موفق بدون رد یا پرش بود.

فایل composeApp/build/compose/binaries/main/app/com.kazemieh.shop.app/Contents/MacOS/com.kazemieh.shop با HOME و CFFIXED_USER_HOME موقت و JAVA_TOOL_OPTIONS شامل user.home موقت و api روی http://127.0.0.1:1/ اجرا شد. پس از ۱۵ ثانیه kill -0 موفق بود و فرایند با TERM بسته شد. این بررسی فقط زنده بودن فرایند را نشان می‌دهد. ورود، خرید، به‌روزرسانی و بازبینی رابط تأیید نشده‌اند. برای بازگشت، تغییرات تست را revert کنید و بستهٔ محلی را از نو بسازید.

<a id="review-20270101"></a>

## بازبینی ۲۰۲۷/۰۱/۰۱

**بازبینی فنی موجودی انجام شد. baseline اجرایی macOS تأیید شد.** مبنای `b1b6825e`، macOS arm64 و بستهٔ محلی 1.0.0. اجرای آفلاین `:composeApp:jvmTest :core:data:jvmTest :core:navigation:jvmTest :composeApp:createDistributable` با اعتبارسنجی سخت‌گیرانهٔ وابستگی‌ها موفق شد. XML به ترتیب شامل ۳۲، ۲۶ و ۲۳ مورد موفق بدون شکست یا پرش بود. فایل اجرایی arm64 بسته با پروفایل خالی موقت و API loopback اجرا شد و پس از ۱۲ ثانیه فعال بود. `packageDmg` و `hdiutil verify` موفق شدند. SHA-256 دیسک `62902a757f142607f4d63600fb3be358f2e10b7e21994c28b5d4720a258c2e05` است.

در کد موجود، Compose Desktop سه قالب Dmg، Msi و Deb را تعریف می‌کند. ورودی بستهٔ JVM از DesktopPackageConfig و BuildSpec خوانده می‌شود. فراخوانی APP_OPEN_URI مشروط به پشتیبانی API همان OS است. Windows 11 x64 و Ubuntu 24.04 x64 در baseline اجرایی این کارت باقی‌اند. `packageMsi` و `packageDeb` را به‌ترتیب روی runner بومی بسازید و نصب آزمایشی، آغاز برنامه و رفتار URI و فقدان پشتیبانی بومی را با SHA بسته ثبت کنید. تست macOS فقط آغاز فرایند و صحت DMG را نشان می‌دهد. گیت نصب پاک و انتشار تغییری نکرده است. بازگشت با revert شواهد است.
