# پیشرفت هم‌زمان

Codex در ۳۱ دسامبر ۲۰۲۶ با مبنای 3de676a0، WordPress 7.2 و MariaDB 10.11 محیط [009](../P13-LMS-CODE-009/summary.md)، دادهٔ ساختگی. در ریشهٔ مخزن، پیش از تغییر، آزمون race.php با پنج پردازش مستقل و کش از قبل پرشده با خطای PROGRESS_CONFLICT و خروجی ۵ شکست خورد. baseline آفلاین Gradle برای compileKotlinJvm و compileKotlinJs ماژول composeApp و jvmTest در core/config/capabilities و navigation و network با خروجی صفر گذشت.

CourseEnrollmentService پس از کنترل دسترسی، قفل پایگاه داده برای همان کاربر و دوره را حداکثر دو ثانیه می‌گیرد، کش را تازه می‌کند، مجوز را دوباره می‌سنجد و در finally قفل را آزاد می‌کند. بدون قفل نتیجه 409 و قابل تکرار است. موقعیت همیشه بیشینه است و پایان درس بر heartbeat و false بدون نسخه مقدم است. false دیگر فرمان بازنشانی نیست. دو کلاینت فعلی فقط پایان مثبت و موقعیت می‌فرستند. استفاده از یک سرور نویسنده با پشتیبانی GET_LOCK لازم است. آزمون روی کلاستر انجام نشد.

بسته‌ها با bash wordpress/build-theme-zip.sh و bash wordpress/build-bridge-zip.sh ساخته و طبق 006 نصب شدند.

    ef81f7bc29b227dd555d42dfbc338d1e3fa7c4ddf16068407ea3838fa53d842b bridge.zip
    9e3cfb43b2a06d6d79cbb2eaf671226d0a94e313cd7db3b61d38dce8980bf2e2 theme.zip
    docker cp docs/evidence/P13-LMS-DATA-010/race.php "$CONTAINER:/tmp/race.php"
    for mode in theme plugin both; do
      docker exec "$CONTAINER" php /tmp/switch.php "$mode"
      for i in 1 2 3; do docker exec "$CONTAINER" php /tmp/race.php; done
    done

۹ اجرای موفق، هر بار دو تکمیل هم‌زمان، سه موقعیت رقابتی با یک رکورد نهایی ۹۸ ثانیه، شش پیام تکراری و دیررس تا ۱۰۰٪ بدون موقعیت باقیمانده. در هر سه حالت مجموعه‌های test-course-*027*.php داخل کانتینر جمعاً ۱۱۱ قبولی. روی قالب مستقل با seed مرحلهٔ 009 و اجرای node docs/evidence/P13-LMS-CODE-009/browser.cjs "$CONTAINER" در Chrome دو نشست، قطع، تلاش دوباره، ادامه و پایان با HTTP واقعی موفق شد. همهٔ خروجی‌های پس از تغییر صفر. تغییر رابط یا مهاجرت ندارد. بازگشت با نصب هم‌زمان دو بستهٔ سازگار قبلی و توقف موقت نوشتن هم‌زمان، بدون پاک کردن داده.
