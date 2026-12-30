# جداسازی نشست در تغییر پروفایل

۳۰ دسامبر ۲۰۲۶، Codex روی macOS، مبنای d5605601. پیش از تغییر دو آزمون جدید ProfileSessionIsolationTest شکست خوردند. ایجاد مجدد TokenManager با همان Settings و هویت دیگر کلیدهای قبلی را باقی می‌گذاشت و تغییر زنده به مقصد دارای توکن قدیمی، آن نشست را برمی‌گرداند. اکنون شناسهٔ فضای فعال در همان Settings نگهداری می‌شود. در تغییر واقعی نشست هر دو طرف پاک می‌شوند. در اولین اجرای ارتقا بدون نشانگر، دادهٔ همان هویت فعلی حفظ می‌شود. داده‌های نامرتبط دست‌نخورده‌اند.

    ./gradlew --offline -I "$INIT" :core:data:jvmTest --tests '*TokenSettingsSecurityTest' --tests '*ProfileSessionIsolationTest' :core:config:capabilities:jvmTest --tests '*PrivateSessionNamespaceTest' --tests '*LastKnownGoodManifestCacheTest'
    ./gradlew --offline -I "$INIT" :core:data:jvmTest :core:config:capabilities:jvmTest
    ./gradlew --offline -I "$WEB_INIT" -Pkotlin.js.yarn=false :core:data:compileKotlinJs

با آینه‌های محلی، هر سه دستور پس از اصلاح کد صفر دادند. گزارش XML دو ماژول ۲۳ و ۶۱ تست، بدون خطا، شکست یا skip. بک‌اند، tenant و origin جداگانه عوض شدند. تست‌های کش نیز بی‌اعتبارسازی مانیفست قبلی و جداسازی ورودی‌ها را کنترل کردند. تست JVM از پیاده‌سازی واقعی TokenManager و یک Settings حافظه‌ای مشترک بین نمونه‌ها استفاده می‌کند. در Android، Settings از EncryptedSharedPreferences است. این آزمون، نصب یا اجرای ذخیره‌ساز روی دستگاه را اثبات نمی‌کند.

گراف برای TokenManager ریسک متوسط و ۲۶ وابستگی از جمله dataModule و AuthRepositoryImpl نشان داد. switchNamespace دو فراخوان تست داشت. در بازگشت نسخه، توکن حذف‌شده بازیابی نمی‌شود و کاربر باید دوباره وارد شود.
