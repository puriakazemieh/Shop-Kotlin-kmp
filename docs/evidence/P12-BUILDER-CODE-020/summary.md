# ساخت و بسته‌بندی وب تک‌پروژه

Codex، ۳۱ دسامبر ۲۰۲۶، مبنا 295a6c44، macOS arm64، Gradle 8.14.3 و Chrome محلی. در مبنا generatePwaFiles هر دو مدخل ثابت carmila و academy را لازم داشت. اکنون با یک محصول فقط پروفایل خودش تولید می‌شود. در حالت کاتالوگ چندمحصولی هر دو خروجی قبلی باقی می‌مانند. قالب مشتری از طریق data-backend و data-target به پروفایل ثابت مقید است. تغییر پارامتر نشانی مجوز سوییچ ایجاد نمی‌کند.

## بازتولید

از ریشه با یک کپی پاک از template شامل تغییرات این کارت در DIR/src و init scriptهای آینهٔ محلی اجرا کنید. مانند [بیلد قبلی](../AUDIT-WEB-DIST/summary.md) وابستگی‌های npm از کش محلی در build/js آماده شدند. Yarn آفلاین در دسترس نبود. از مسیر npm پروژه استفاده شد.

    PYTHONPATH=tools/builder python3 -B docs/evidence/P12-BUILDER-CODE-020/fixture.py "$DIR/src"
    (cd "$DIR/src" && NODE_OPTIONS=--max-old-space-size=6144 npm_config_offline=true npm_config_ignore_scripts=true ./gradlew --offline --max-workers=2 -I "$ANDROID_INIT" -I "$WEB_INIT" -Pkotlin.js.yarn=false :composeApp:jsBrowserDistribution)
    PYTHONPATH=tools/app-builder python3 -B docs/evidence/P12-BUILDER-CODE-020/package_test.py "$DIR"
    node docs/evidence/P12-BUILDER-CODE-020/browser.cjs "$DIR"

در اجرای جدا روی کاتالوگ اصلی، generatePwaFiles موفق شد. با همان fixture و انتخاب independent به‌جای theme در کپی دوم نیز خروجی SPRING با کلید blue و tenant آزمایشی t و مبدأ HTTPS صحیح و بدون app-config-wp تولید شد. این آزمایش از سرور واقعی Spring استفاده نکرد.

    E2E_BROWSER_CHANNEL=chrome node_modules/.bin/playwright test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile --workers=1

۳۲ قبولی و ۴ پرش مخصوص staging. روی تصویر ثابت Temurin 17 با شناسهٔ sha256:163b4478e9f04b27dfa6e0c598fe27727b7bf79b75acd2638cff9d264c258735 آزمون isolation.py از 006 نیز موفق بود. این تصویر به‌تنهایی ابزار کامل کامپایل وب ندارد. در آزمون منفی با JS قدیمی و پیکربندی تازه، صفحه به canvas نرسید. کنترل ناسازگاری مبدأ کامپایل‌شده اضافه شد و همان نمونه پیش از بسته‌بندی رد شد.

بازگشت با revert کارت و بازیابی ZIP قبلی همان پروژه است. اطلاعات و تراکنش واقعی استفاده نشد.

## بررسی اجرای اولیه

بیلد اول با fixture قبلی 008 پس از ۲۰ دقیقه و یک ثانیه موفق شد. Webpack برای ۱۰٫۶ MiB و بازنویسی مسیر source map هشدار داد. خروجی بسته‌بندی بدون map بود و دو بار ZIP یکسان تولید شد. با وجود کامپایل موفق، Chrome هنگام ساخت ProductBuildSpec شناسهٔ فرضی course را رد کرد. هیچ‌یک از آن فایل‌ها قابل تحویل نیست. در ورودی جدید از content.blog استفاده می‌شود. python3 -B -m unittest discover -s tools/app-builder برای رد شناسهٔ ناشناخته، وابستگی ناقص و تکرار موفق بود. بازآزمایی مرورگر با خروجی جدید و پذیرش کامل از پنل تا تحویل در 022 باز است. اجرای Gradle در کپی مجزای میزبان انجام شد، تصویر کامل ابزار لینوکسی در دسترس نبود.

## بازآزمایی مرورگر

[گزارش 016](../P12-QA-AUTO-016/summary.md) موفقیت اجرای Chrome با بیلد تازه، به‌روزرسانی و قطع سرور را ثبت می‌کند. پذیرش تحویل از پنل باز است.
