# نمایش وضعیت اتصال بالای صفحه

Codex · ۲۰۲۶-۱۲-۳۰ · macOS 26.6 arm64 و Xcode 26.6 · e4b86f8b

در [تصویر قبلی](../P16-IOS-CODE-001A/simulator.png) ساعت و Dynamic Island روی متن افتاده بودند. گراف App را UNKNOWN گزارش داد. بررسی مستقیم MainActivity و MainViewController و main در JVM و web نشان داد هر چهار ورودی App را فراخوانی می‌کنند. در شاخه خطای manifest پس از بازیابی نشست، ستون بیرونی اکنون فاصله‌های بالایی و جانبی safeDrawing را مصرف می‌کند. مسیر Ready تغییر نکرد.

برای بازتولید با مخزن موقت و نسخه‌های قفل‌شده از ریشه اجرا شد.

    ./gradlew --offline --max-workers=2 -I "$INIT" :composeApp:compileKotlinJvm :composeApp:compileKotlinJs :composeApp:compileAndroidMain

[توالی ساخت شبیه‌ساز](../P16-IOS-BIZ-001/summary.md) را با CODE_SIGNING_ALLOWED=YES و CODE_SIGN_IDENTITY=- تکرار کردم. در یک iPhone 16 جدید با iOS 26.5 بدون حساب، simctl install و launch و بررسی پردازه بعد از ۱۱ ثانیه و io screenshot اجرا شدند. شبیه‌ساز موقت پس از آزمایش حذف شد.

هر سه کامپایل و ساخت و اجرای iOS با خروجی صفر گذشت. در [تصویر جدید](simulator.png) تمام متن و دکمه زیر نوار وضعیت دیده می‌شوند. مسیر شبکه، چرخش و تصویر سایر سکوها در این تست بررسی نشد.
