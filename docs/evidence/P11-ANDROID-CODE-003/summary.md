# هویت بسته اندروید

۳۰ دسامبر ۲۰۲۶ · Codex، macOS arm64، JBR 21، SDK و build-tools 36.0.0، مبدأ 6246ebc. در آزمون پیش از تغییر، aapt روی APKهای carmila و academy برای هر دو نام Carmilla گزارش کرد و verify.py در بررسی نام رد شد. آینه‌های ناقص Gradle در مرحله انتخاب پلاگین رد شدند. با همان آینه کامل محلی [آزمون پیشین](../P11-ANDROID-CODE-002C/summary.md) و بدون تغییر سیاست صحت وابستگی، compileKotlinJvm و assembleCarmilaRelease موفق شدند.

در androidApp داده‌های AndroidBuildIdentity برای تولید منابع هر flavor و تعیین شناسه و نسخه در زمان ساخت استفاده می‌شوند. نام‌ها از مقادیر نمایشی شش برند موجود انتخاب شدند. رنگ‌ها برای تفکیک نسخه‌های آزمایشی هستند. آیکون حلقه قدیمی حفظ شده و رنگش با هویت تغییر می‌کند. فایل‌های styles برای پیش و پس از API 31 جدا هستند. این تنظیمات روی نام نمایشی محتوای دریافتی از سرور اثر ندارند. پیش‌نیاز اتصال واقعی را از هویت مستقل و به گیت عرضه متصل کردیم. برای بازگشت تغییرات Gradle، manifest و منابع را با هم به نسخه پیشین برگردانید.

از ریشه با INIT همان آینه و aapt از build-tools روی PATH اجرا کنید.

    ./gradlew --offline -I "$INIT" --max-workers=2 :composeApp:compileKotlinJvm :androidApp:assembleCarmilaRelease
    ./gradlew --offline -I "$INIT" --max-workers=2 -I docs/evidence/P11-ANDROID-DISC-001/inventory.gradle :androidApp:checkLegacyIds :androidApp:assembleRelease
    python3 docs/evidence/P11-ANDROID-CODE-003/verify.py

فهرست ۱۲ ترکیب Debug و Release با [مبنای ثبت‌شده](../P11-ANDROID-DISC-001/variants.txt) مقایسه شد. برای آزمون نصب، از خروجی بدون امضا کپی بگیرید، فقط با کلید یکبارمصرف خارج مخزن توسط apksigner امضا و verify کنید. روی شبیه‌ساز خالی Android 37.1 با adb install -r نصب کنید، سپس با adb shell am start -W -n و نام بسته به همراه /com.kazemieh.shop.MainActivity اجرا کنید. نام دو برنامه باید متفاوت باشد. اجرا در حالت بدون تنظیمات آنلاین برای این آزمایش قابل انتظار است. این بررسی تأیید کلید محصول، اتصال یا انتشار نیست.

هر سه دستور خروجی صفر داشتند. شش APK با عنوان و رنگ متمایز و شناسه و نسخه قبلی و ۱۲ ردیف بدون اختلاف ثبت شدند. هر دو نصب هم‌زمان در pm list packages دیده شدند و هر دو اجرا Status ok و پردازه فعال داشتند. [آموزشگاه](academy.png) و [کارمیلا](carmila.png) با نمایش مجزای برند و وضعیت امن بدون اتصال دیده شدند.
