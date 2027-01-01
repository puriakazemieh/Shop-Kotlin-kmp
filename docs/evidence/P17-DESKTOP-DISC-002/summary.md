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
