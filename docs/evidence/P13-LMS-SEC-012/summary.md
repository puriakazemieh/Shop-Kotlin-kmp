# پاسخ دانشجو و نمرهٔ سرور

Codex، ۳۱ دسامبر ۲۰۲۶، 165ec2d3 در [محیط 011](../P13-LMS-CODE-011/summary.md). قبل از اصلاح بررسی option fields شکست خورد چون correct حتی به شکل null در JSON بود. اکنون گزینه فقط text دارد. course و lesson با ساخت صریح فهرست فیلدها از سؤال داخلی جدا شده‌اند. پاسخ شخصی no-store است و answers عددی به آرایه تبدیل نمی‌شود. هیچ تنظیم استثنای Plugin Check تغییر نکرد.

در کلاینت مسیرهای getQuiz و getLessonQuiz در AcademyRepositoryImpl.kt فقط QuizOption(it.text) می‌سازند. دو استفادهٔ correct در AdminAcademyRepositoryImpl.kt برای تألیف سؤال توسط مدرس است. DTO مشترک برای نگارش سازگار باقی مانده و مقدار دانشجو پیش‌فرض null است. SubmitQuizRequestDto و درخواست درس فقط پاسخ انتخاب‌شده را می‌فرستند. آزمون تعیین سطح و API مدیر خارج از این کارت هستند.

فرمان‌های ریشهٔ مخزن پس از نصب ZIP با اسکریپت‌های 011

    eacf255079841dffeaca3ebf88f66168fbbc4979d298684b583cdfcd16665ae4 bridge.zip
    f28d66e6203530fb9402bf4f7eb4525ebdfaeb5e0d1951c7967c22e58815e600 theme.zip
    docker cp docs/evidence/P13-LMS-CODE-011/quiz.php "$CONTAINER:/tmp/test11.php"
    docker cp docs/evidence/P13-LMS-SEC-012/private.php "$CONTAINER:/tmp/private.php"
    for mode in theme plugin both; do
      docker exec "$CONTAINER" php /tmp/switch.php "$mode"
      docker exec "$CONTAINER" php /tmp/private.php
    done

۴۸ درخواست HTTP با نشست‌های ساختگی در هر سه نصب جمعاً موفق شدند. علاوه بر 011، هدر no-store و ساختار کامل سؤال و گزینه کنترل شد. ورودی scalar با 400 رد شد. نمرهٔ ارسالی ۱۰۰ و حدنصاب صفر و قبولی ادعایی روی نمرهٔ محاسبه‌شدهٔ صفر، حدنصاب ۶۷ و عدم صدور گواهی اثر نداشت. بررسی‌های 027 هسته ۱۱۱ قبولی و Gradle آفلاین مبنای 011 قبل از تغییر ۲۹۸ وظیفه، همگی خروجی صفر. UI تغییری ندارد. بازگشت با توقف API آزمون، نصب دو بستهٔ قبلی و بررسی مجدد پاسخ پیش از بازگشایی.
