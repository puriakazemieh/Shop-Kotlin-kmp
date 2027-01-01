# شمارش رضایت‌محور آموزش

Codex، ۳۱ دسامبر ۲۰۲۶، d7e97d3e. در مبنای قالب مستقل مسیر 404 بود. مصرف‌کنندهٔ مشترک AcademyMetrics برای حالت مستقل و Bridge از قرارداد قبلی telemetry/events استفاده می‌کند. رخدادهای نام‌ثابت academy_view پس از دریافت جزئیات، academy_enroll پس از موفقیت ثبت‌نام، academy_start هنگام ورود به یادگیری دارای درس، academy_complete هنگام رسیدن پاسخ پیشرفت به ۱۰۰، academy_quiz بعد از ثبت آزمون و academy_certificate هنگام مشاهدهٔ نخستین نتیجهٔ قبولی همراه شمارهٔ گواهی ثبت می‌شوند. شروع به معنای ورود به یادگیری است و تضمین پخش ویدئو نمی‌دهد.

پیش‌فرض کلاینت غیرفعال است. پس از رضایت فقط نام، نوع کلاینت، شناسهٔ سایت و consent ارسال می‌شود. ذخیره فقط شمارندهٔ روزانه به تفکیک سایت و نوع کلاینت با حذف تاریخ‌های قدیمی‌تر از ۹۰ روز هنگام ثبت است. محتوای درس، نمره، پاسخ، شمارهٔ گواهی، هویت بازدیدکننده یا شناسهٔ نشست وارد گزارش نمی‌شود. شمارش تقریبی رویدادها مسیر فردی و تعداد خریدار یکتا را تعیین نمی‌کند. رقابت هم‌زمان نوشتن option می‌تواند شمارش را کاهش دهد.

محیط و نصب طبق 011، از ریشه

    5664ad9482cf85d9c03dcfbdf825823470d56c7d90cb8be15abbe82f478d9a58 bridge.zip
    f9ac4f2c2adb7745a64840fcb44cf4eb591dfc551d370f3ff9e79419c5adc1db theme.zip
    ./gradlew --offline :composeApp:jvmTest --tests '*TelemetryPrivacyTest' :core:config:capabilities:jvmTest :core:navigation:jvmTest :core:network:jvmTest :composeApp:compileKotlinJs :composeApp:compileKotlinJvm
    docker cp docs/evidence/P13-OBSERVABILITY-CODE-019/events.php "$CONTAINER:/tmp/events.php"
    for mode in theme plugin both; do
      docker exec "$CONTAINER" php /tmp/switch.php "$mode"
      docker exec "$CONTAINER" php /tmp/events.php
    done

خروجی صفر. Gradle با تنظیمات محلی Android مرحلهٔ 011، ۳۰۵ وظیفه و ۲ تست حریم خصوصی با دریافت HTTP واقعی روی loopback و بررسی لغو و تغییر سایت. ۳۰ درخواست Apache روی سه نصب، هر بار ۶ پذیرش 202 و رد رضایت منفی، سایت و نام نامعتبر و مبدأ نامعتبر. مقایسهٔ دقیق option با شش شمارنده و بازگرداندن مقدار قبلی. مسیرهای کلاینت و وردپرس مستقل آزموده شدند. تعامل واقعی کل رابط و مسیر Spring در این سنجش نبود. بازگشت با غیرفعال‌کردن رضایت، برگرداندن بسته‌ها و حفظ شمارنده‌های قبلی.
