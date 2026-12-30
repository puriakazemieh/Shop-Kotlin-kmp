# خروجی وب و وضعیت فازهای ۰۰ تا ۱۰

۳۰ دسامبر ۲۰۲۶، کد وب 98061540، macOS arm64، Chrome 159 و Node 26.5.1. [نتایج](results.txt) و [وضعیت](status.txt) پس از [دورهٔ قبلی](../AUDIT-00-10-FOLLOWUP/summary.md). از ۵۴۳ کارت محصول، ۵۱۴ مورد بسته‌اند و [۲۹ مورد](../P10-PWA-A11Y-022/open.md) شامل ۱۶ مسدود و ۱۳ منتظر پذیرش‌اند. صف، کارت‌ها، ردیف‌های چک‌لیست و تعدادهای راهنما مغایرت تازه ندارند. هفت مدرک جایگزین و دو وابستگی تاریخی در [بررسی پیشین](../AUDIT-00-10-FINAL/summary.md) توضیح داده شدند. پذیرش قبلی به مجوز انتشار تبدیل نشده است.

## بازتولید

از ریشه، با [مخزن محلی AndroidX](../AUDIT-WEB-ANDROIDX/summary.md) و [آماده‌سازی npm](../AUDIT-WEB-DIST/summary.md)، INIT را به init script همان مخزن تنظیم کنید. اجرای حاضر از کش گرم استفاده کرد. دریافت مستقیم وابستگی‌ها در محیط پاک بررسی نشد.

    NODE_OPTIONS=--max-old-space-size=6144 ./gradlew --no-daemon --offline -I "$INIT" -Pkotlin.js.yarn=false :composeApp:jsBrowserDistribution --max-workers=2 --console=plain
    python3 -m http.server 18771 --bind 127.0.0.1 --directory composeApp/build/dist/js/productionExecutable

در ترمینال دیگر با CHROME_CHANNEL=chrome اجرا کنید.

    export CHROME_CHANNEL=chrome
    for f in P08-PWA-CODE-004/check-icons P08-PWA-CODE-004/install AUDIT-WEB-DIST/smoke P08-QA-AUTO-015F/real-guards AUDIT-P10-NAV-A11Y/key-test AUDIT-P08-SPRING-BOOT/profiles AUDIT-P08-OFFLINE-ROOT/root-offline AUDIT-P08-UPDATE/update-check P08-PWA-CODE-011/push-cdp
    do
        node "docs/evidence/$f.cjs" || exit 1
    done
    node --test tests/e2e/notification-worker.check.cjs
    bash docs/evidence/AUDIT-P10-PROXY/check.sh
    python3 docs/evidence/AUDIT-00-10-INDEX/check.py

- ساخت در ۱۷ دقیقه پایان یافت. ZIP محلی .artifacts/web/Carmilla-web-98061540.zip با zip -qX و ترتیب ثابت از فایل‌های توزیع بدون map و webpack.config.d و .DS_Store ساخته شد. unzip -tq موفق شد. با Python zipfile مجموعهٔ مسیرها و بایت هر ۶۳ فایل با توزیع آزموده‌شده برابر بود. این خروجی وب عمومی، بستهٔ مجاز فروش یک SKU خاص نیست.
- نصب، ورود دو نمایه، آفلاین، به‌روزرسانی و برگشت worker، کلیک اعلان و [پراکسی HTTPS محلی](../AUDIT-P10-PROXY/summary.md) موفق بودند. در اجرای اول پس از ثبت موفق چهار کنترل مهمان، فرایند هنگام خروج باقی ماند و متوقف شد. اجرای تازهٔ کامل با کد صفر تمام شد.
- [ارسال HTTPS](../AUDIT-P08-HTTPS/summary.md) بدون DIST و با همان مهلت عادی برای هر دو نمایه ۲۰۱، اعلان صحیح، حذف و ۴۱۰ و reload موفق داشت. [Orca](../AUDIT-P10-FOCUS/summary.md) با جایگزینی توزیع کامل روی همان میزبان جدا، بازخوانی اجباری و ۱۲ ثانیه انتظار در هر دو اندازه آزمایش شد. [متن گفتار](orca.txt) شامل تکرار نام جستجو در یک حرکت است. کیفیت تلفظ و سایر صفحه‌خوان‌ها ارزیابی نشدند.
- [رگرسیون فاز ۰۹](../P09-QA-AUTO-002/summary.md) دو بار با همان دستور و گزارشگر و خروجی endbrowser1.json و endbrowser2.json اجرا شد. در هر بار ۳۲ موفق، چهار مورد staging اجرا نشده، صفر شکست و صفر ناپایدار. این‌ها گزارش Actions نیستند.

## موانع عرضه

پنج کارت Elementor Pro با وجود موفقیت [ذخیره در Free](../AUDIT-P04-EDITOR/summary.md)، چهار کارت پرداخت، یک کارت CI و نوزده کارت فاز ۱۰ باقی مانده‌اند. [۲۹ یافتهٔ Plugin Check](../AUDIT-P04-POLICY/summary.md) مستقل از تعداد کارت‌ها هستند. انتشار، تغییر زیرساخت، پرداخت واقعی و پذیرش تجاری انجام نشد.
