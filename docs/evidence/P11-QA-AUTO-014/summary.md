# P11-QA-AUTO-014

۳۱ دسامبر ۲۰۲۶، Codex، macOS arm64، مبنای 67207c6d، Shop11 API 37. روی آینهٔ Gradle محلی فرمان زیر با خروجی ۰ و ۳۱ آزمون موفق بدون skip اجرا شد. ۷ آزمون Release اندروید، ۱۱ دامنه و ۱۳ یکپارچگی و حریم خصوصی.

    ./gradlew :composeApp:compileKotlinJvm :androidApp:testCarmilaReleaseUnitTest :core:domain:jvmTest :composeApp:jvmTest --tests '*HostedRedirectOpaqueSessionTest' --tests '*FoundationSmokeRealAdapterTest' --tests '*TelemetryPrivacyTest'

با adb و Android Build Tools 36 در PATH و ANDROID_SERIAL همان AVD دورریختنی، `bash docs/evidence/P11-QA-AUTO-014/release.sh "$SIGNED_TEST_APK" "$TEST_CERT_SHA256"` خروجی ۰ داشت. از فایل Carmila با امضای موقت و اثر ثبت‌شده در 013 استفاده شد. ابتدا release_receipt.py مشخصات و امضا را تطبیق داد. سپس به‌روزرسانی محلی و VIEW با scheme برنامه در حالت سرد، گرم و پس از force-stop اجرا شد. UIAutomator سه بار پیام عدم دسترسی و بازگشت را دید و متن موفقیت یا شناسهٔ پرداخت را ندید. PID در حالت گرم ثابت و بعد از توقف عوض شد. این سناریو پاسخ سرور تأییدشده را جعل نمی‌کند. حفظ سبد معلق و پاک‌سازی پس از تأیید در آزمون HTTP JVM بررسی شد.

تست رگرسیون محلی است. App Links تأییدشده، پرداخت با حساب واقعی، کمبود حافظهٔ سیستم و دامنهٔ مشتری مستقل‌اند. هیچ حساب یا تراکنش واقعی ایجاد نشد. بازگشت با revert همین کامیت.
