# آزمون نسخهٔ انتشار Android

Codex، ۳۱ دسامبر ۲۰۲۶، macOS arm64، قالب 7b764a78، Android SDK 36 و شبیه‌ساز جداگانه Shop12 پورت 5572 با API 37.1. قبلاً ابزار رسید SKU را کلید flavor فرض می‌کرد. اکنون برای محصول با شناسهٔ جداگانه brand صریح لازم است و هر دو با کاتالوگ تطبیق داده می‌شوند.

در DIR/‌android کپی پاک قالب از git archive قرار دهید. خارج از پروژه در DIR یک کلید PKCS12 یک‌بارمصرف با نام test.p12 و alias برابر qa بسازید. گذرواژه را فقط در فایل خصوصی sign.pass و SHA-256 گواهی عمومی DER را به صورت hex در public.sha256 نگه دارید. برای V برابر ۱ و سپس ۲ از ریشه اجرا شد.

    E=docs/evidence/P12-BUILDER-CODE-021
    REV=$(git rev-parse 7b764a78)
    PYTHONPATH=tools/builder python3 -B "$E/fixture.py" "$DIR/android" "$V" "$REV"
    (cd "$DIR/android" && ./gradlew --offline --max-workers=1 -I "$ANDROID_INIT" -PandroidTemplateRevision="$REV" -PbackendProfile=WORDPRESS -PandroidDistribution=direct :androidApp:assembleCarmilaRelease :androidApp:bundleCarmilaRelease)
    bash "$E/verify.sh" "$DIR" "$V"

هر دو Gradle موفق، اولی ۱۳۶ و دومی ۳۳ ثانیه، ۸۳۰ کار در هر بار. آرگومان‌های دوم از plan دریافت شدند. APK و AAB بدون امضا در ZIP کاندید هستند. [نتایج](results.txt) شامل نسخه، هش کاتالوگ، تأیید AAB، هش APK و AAB و نصب و آغاز فعالیت است. هر دو APK با کلید موقت واحد verify شدند. demo-sku با flavor کارمیلا، برچسب Shop Twelve، org.example.shop12 و نسخهٔ صحیح تطبیق یافت. SKU اشتباه، target غیرمجاز، قابلیت ناشناخته و backend دیگر رد شدند.

    PYTHONPATH=tools/app-builder:tools/builder python3 -B "$E/broker.py" "$DIR"

واسط امضا با دو کاندید واقعی و provider ساختگی، نسخهٔ ۱ را به جای نسخهٔ ۲ رد کرد، تنها یک بار اجازه داد و تکرار را نپذیرفت. کلید و فایل گذرواژهٔ موقت حذف شدند. [تصویر](release2.png) و UIAutomator پس از ارتقا حالت امن و غیرفعال بودن commerce.core را تأیید کردند. دامنهٔ example.org سرویس واقعی نیست. هویت نصب تغییر کرد ولی لوگوی داخل برنامه همچنان کارمیلا است.

پذیرش شبکه، نمای کامل برند، سه میزبان و تحویل از پنل در 022 باز است. بیلد در کپی جداگانه روی میزبان اجرا شد. تصویر کامل Gradle و SDK برای اجرای Docker و اتصال به مخزن عملیاتی در دسترس نیست. برای بازگشت، کاندیدها را از تحویل کنار بگذارید و کامیت adapter را revert کنید. downgrade روی دادهٔ کاربر انجام نشود.
