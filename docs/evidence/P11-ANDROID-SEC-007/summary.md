# آزمون واقعی ماندگاری و پاک شدن نشست

۳۰ دسامبر ۲۰۲۶ · Codex · fecb6bcf، macOS arm64، شبیه‌ساز اختصاصی Shop11 با API 37.1. پیش از اصلاح، dumpsys پرچم ALLOW_BACKUP را نشان داد و بررسی همان پرچم روی دستگاه در SessionProbe رد شد. آینه محلی INIT کارت 003 با metadata نسخه قفل‌شده Compose ui-tooling و data و preview تکمیل شد. تغییری در قفل یا سیاست وابستگی ندادیم.

    ./gradlew --offline -I "$INIT" --max-workers=2 -PsessionProbe=true :composeApp:compileKotlinJvm :core:data:jvmTest :core:network:jvmTest :androidApp:assembleCarmilaDebug :androidApp:assembleCarmilaDebugAndroidTest
    ANDROID_SERIAL=emulator-5572 bash docs/evidence/P11-ANDROID-SEC-007/device.sh

ساخت و ۲۴ تست داده و ۱۹ تست شبکه بدون شکست یا صرف‌نظر گذشت. با تست اختصاصی روی نصب Debug خالی و داده ساختگی، سه بار force-stop و شروع instrumentation انجام شد. save، restart و purged هر سه موفق بودند. runner آزمون پیش از خواندن Koin منتظر آماده شدن برنامه می‌ماند. در این آزمون، دو کلید متنی قدیمی و یک کلید فضای خصوصی حذف شدند، مقدار نامرتبط ماند. توکن‌های نمونه با Android Keystore و EncryptedSharedPreferences ذخیره و پس از بستن پردازه خوانده شدند و در فایل تنظیمات متنی و logcat دیده نشدند. signOut واقعی، تغییر tenant و مبدأ و نوع backend و بازگشت و اطلاع انقضا هر دو مقدار را پاک کردند. انقضا اکنون قبل از فراخوانی listener داده را پاک می‌کند. رد اعتبار refresh در مسیر شبکه با پاسخ مصنوعی تست شده است. ابطال عملیاتی از سرور مشتری آزمایش نشد.

روی همین AVD موقت، ابتدا adb shell bmgr transport com.android.localtransport/.LocalTransport و سپس bmgr enable true و bmgr backupnow com.kazemieh.shop اجرا شد. نتیجه اختصاصی بسته Backup is not allowed بود. پس از آن bmgr enable false اجرا شد. برای API 31 به بعد قواعد انتقال دستگاه نیز مستقل از [allowBackup](https://developer.android.com/identity/data/autobackup) تنظیم شده‌اند. انتقال فیزیکی بین دو سازنده آزموده نشده است. بازگشت به نسخه قبلی فقط با حفظ منع backup و حذف اطلاعات متنی مجاز است. داده قدیمی عمداً بازیابی نمی‌شود و کاربر نیاز به ورود دوباره دارد.
