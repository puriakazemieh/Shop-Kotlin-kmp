# تولید منابع از مشخصات مجاز

Codex، macOS arm64، ۳۱ دسامبر ۲۰۲۶، مبنا 7f4acd7d. پیش از تغییر قالب از دو فایل ثابت پروژه می‌خواند. tools/builder/resources.py همان دو ورودی products.json و android-identities.json را از snapshot و کاتالوگ مورد اعتماد نسخهٔ قالب در یک ZIP بدون زمان متغیر تولید می‌کند. کاتالوگ باید برای هر revision ثابت باشد. فایل مشتری و فرمان دلخواه گرفته نمی‌شود. بازگشت با حذف کپی آزمایش و revert انجام می‌شود.

از ریشه در DIR خالی و با اسکریپت‌های init آینهٔ محلی اجرا کنید.

    python3 -B -m unittest discover -s tools/builder
    git archive 7f4acd7d | tar -xf - -C "$DIR"
    PYTHONPATH=tools/builder python3 -B docs/evidence/P12-BUILDER-CODE-008/fixture.py "$DIR"
    cd "$DIR"
    ./gradlew --offline --max-workers=2 -I "$ANDROID_INIT" -I "$WEB_INIT" :composeApp:generateProductSpecs :composeApp:compileKotlinJs

۲۳ تست موفق. در هر سه منشأ، دو بار تولید همان درخواست به بایت‌های یکسان رسید. تغییر tenant، برند، پروفایل داده، فهرست compiled، مبدأ ناامن و متن قابل تزریق رد شدند. SHA-256 بستهٔ ورودی پوسته c8b904aa49936580b317c0a86ae098b94a553380d0a8deb2fc81d5e858c7f57f است. در فایل GeneratedProductSpecs.kt خروجی واقعی Gradle، تنها ورودی blue با tenant آزمایشی t، فروشگاه آبی، theme-sku، پروفایل WORDPRESS، مبدأ https://store.example.org و تنها قابلیت آزمایشی course مشاهده شد.

این نتیجه به تکرارپذیری بستهٔ تنظیمات مربوط است. تکمیل آزمون خروجی نصب‌شدنی و دریافت فایل از پنل هر دو میزبان با fingerprint متناظر در 020، 021 و 022 باقی می‌ماند.

کامپایل Kotlin/JS در کپی مستقل با Gradle 8.14.3 و خروج ۰ در ۱۲۳ ثانیه پایان یافت. ۱۵۵ کار شامل ۳۵ نتیجه از cache بود. هشدار موجود Delicate API در main.kt خط ۳۴ باقی ماند.
