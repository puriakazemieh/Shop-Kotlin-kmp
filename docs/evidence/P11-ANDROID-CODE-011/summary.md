# P11-ANDROID-CODE-011

Codex، ۳۰ تا ۳۱ دسامبر ۲۰۲۶، مبنای f1f3f225. دامنهٔ این اجرا نسخهٔ وردپرسی فروشگاه است. طبق [راهنمای Google Play](https://support.google.com/googleplay/android-developer/answer/13327111) دسترسی درون برنامه به صفحهٔ وب درخواست حذف و دسترسی مستقل از برنامه لازم است. SettingsScreen در مسیر پروفایل قابل پیمایش شد. ProfileNavigation مقصد را از BackendProfile می‌گیرد. AccountRightsUrl فقط مسیر مجاز همان میزبان را باز می‌کند. برای Spring هیچ مسیر حذف قابل تأییدی وجود نداشت. لینک ساختگی نمایش نمی‌دهیم و عرضهٔ Spring همچنان گیت مستقل دارد.

پیش از تغییر compileKotlinJvm و آزمون capabilities موفق. ابتدا AccountRightsUrlTest به علت نبود تابع شکست خورد. در اجرای نهایی با آینه محلی آفلاین ۶۳ آزمون موفق و صفر رد یا skip، خروجی فرمان صفر بود.

    ./gradlew -PcarmillaApiBase=http://10.0.2.2:47895/ :core:config:capabilities:jvmTest :composeApp:compileKotlinJvm :composeApp:compileKotlinJs :androidApp:assembleCarmilaDebug

روی Shop11 با API 37 و نسخهٔ Carmila debug، در حالت مهمان و بدون دسترسی به manifest، ورود به پروفایل و سپس تنظیمات و لمس «درخواست حذف حساب یا دریافت داده‌ها در وب» مرورگر خارجی را باز کرد. فقط GET نشانی /?carmilla_account=privacy از loopback پورت 47895 به وردپرس آزمایشی 7.2 در شبکهٔ جداگانهٔ Docker هدایت شد. پاسخ 200 بدون پارامتر حساب، [تصویر صفحه](web.png) شامل عنوان، نام سایت آزمایشی، توضیح حذف و نگهداری، ورود و بازیابی بود. آزمون ثبت و تأیید هر دو درخواست از طریق HTTP در [011A](../P11-ANDROID-CODE-011A/summary.md) است. مورد 404 مربوط به favicon مرورگر بود. محیط و پراکسی حذف شدند.

برای عرضه، نشانی HTTPS واقعی همان نصب وردپرس را در مرورگر ناشناس و از تنظیمات گوشی کنترل و در فرم Data Safety ثبت کنید. تأیید دامنه و سیاست نگهداری هر خریدار خارج از این آزمون است. بدون تغییر دیتابیس، بازگشت با revert کامیت.
