# لینک نتیجه پرداخت در Android

۳۰ دسامبر ۲۰۲۶ · Codex · d97f67b5، macOS arm64، Android 37.1. مبنا نامعتبر بود. تنها myapp و token پذیرفته می‌شد. آزمون‌های قبلی سبز و دو آزمون جدید تا افزودن paymentReturn قابل کامپایل نبودند. اکنون سه مسیر در ورودی اندروید، کنترل مقصد و واگذاری شناسه یکتا به parser مشترک دارند. آدرس HTTPS همان مسیر پیش‌فرض HostedRedirectService وردپرس است. نام میزبان هر flavor از تنظیم ساخت مستقل می‌آید. در نبود میزبان، alias و autoVerify خاموش‌اند. با مقدار حاوی scheme ساخت رد شد. [خطای منبع ترجمه](u-link.png) در مسیر قطع ارتباط با anyToString به [متن فارسی](u-link-good.png) تبدیل شد.

    ./gradlew --offline -I "$INIT" --max-workers=2 -PpaymentReturnHost.carmila=checkout.example.test :composeApp:compileKotlinJvm :androidApp:testCarmilaReleaseUnitTest :composeApp:jvmTest --tests '*HostedRedirectOpaqueSessionTest' :androidApp:assembleCarmilaRelease
    ./gradlew --offline -I "$INIT" -I "$WEB_INIT" :composeApp:compileKotlinJs
    ANDROID_SERIAL=emulator-5572 bash docs/evidence/P11-ANDROID-CODE-006/device.sh

INIT و WEB_INIT آینه محلی وابستگی‌های Android و JS هستند. ساخت‌ها و هفت تست Android و دو تست مشترک با خروجی صفر. AVD خالی Shop11 و APK امضاشده آزمایشی طبق کارت 003. با مقصد explicit در اجراهای سرد، گرم و پس از بستن پردازه Status ok ثبت شد. PIDها 4981، 4981 و 5047 بودند. پارامتر status=success موفقیت نمایشی نساخت. تست مشترک تأیید وضعیت سرور و حفظ سبد در پاسخ ناموفق را پوشش داد. هیچ پرداختی ایجاد نشد.

نتیجه دامنه آزمایشی 1024 بود و تأیید واقعی نشد. برای [آزمون دامنه](https://developer.android.com/training/app-links/verify-android-applinks) روی دامنه دارای مجوز، /.well-known/assetlinks.json را با شناسه برنامه و اثر انگشت عمومی گواهی نصب همان کانال قرار دهید. با آن دامنه بسازید، adb shell pm verify-app-links --re-verify com.kazemieh.shop و سپس adb shell pm get-app-links com.kazemieh.shop را اجرا کنید. فقط verified و باز شدن بدون تعیین بسته، همراه با پاسخ معتبر نشست آزمایشی، قابل قبول است. با پاسخ معلق و status جعلی، سفارش و سبد نباید تغییر کنند. این اجرا به سرور واقعی وصل نشد و چک‌باکس مشترک T10–T11 باز است. بازگشت با حذف تنظیم میزبان و بازسازی APK برای خاموش کردن HTTPS ممکن است.

[بازآزمون محلی ۱ ژانویهٔ ۲۰۲۷ و معیار باقی‌مانده](../P11-ANDROID-OPS-017/recheck-20270101/summary.md).
