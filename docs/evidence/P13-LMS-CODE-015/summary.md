# پنل مدیریت آموزش

Codex، ۳۱ دسامبر ۲۰۲۶، مبنا cc48a477، محیط [006](../P13-LMS-CODE-006/summary.md)، macOS، Chrome 159، WordPress 7.2 و PHP 8.3 و WooCommerce 8.5.2. قبل از تغییر پنل مدیر 404 می‌داد. پس از افزودن پنل، WooCommerce برای مدرس به حساب کاربری redirect می‌کرد. رفع فقط برای admin.php و صفحهٔ آموزش مجاز است. مدرس مجوز عمومی ویرایش نوشته‌ها نگرفت.

از پیشخوان آموزش یا /wp-admin/admin.php?page=carmilla-academy، ایجاد در حالت پیش‌نویس و ویرایش محتوا، افزودن درس و آزمون، ثبت‌نام مدت‌دار یا لغو/بازنشانی و انتشار/پیش‌نویس/زباله‌دان گروهی تا ۲۵ دوره. نقش مدرس طبق 005 مالکیت لازم دارد و اعمال مدیریتی جدا هستند. حذف فیزیکی انجام نمی‌شود. صفحهٔ مستقل افزونه از [carmilla_courses] و [carmilla_course id="..."] استفاده می‌کند.

بسته‌ها با اسکریپت‌های 011 ساخته شدند. SHA256

    9267f82ce06e7f427a5ee99edfd1e5b1f78d7dca49bd18bf377d413c88157868 bridge.zip
    120be330592a3ed97de2955d416acf3bf2742cf9617bbe7f585e41350e4f3887 theme.zip

از ریشه، با نصب بسته‌ها و اسکریپت switch مرحلهٔ 006 در کانتینر آزمایشی

    QA=docs/evidence/P13-LMS-CODE-015
    docker cp "$QA/panel.php" "$CONTAINER:/tmp/panel.php"
    docker cp "$QA/cross.php" "$CONTAINER:/tmp/cross.php"
    docker cp docs/evidence/P13-LMS-SEC-005/roles.php "$CONTAINER:/tmp/roles.php"
    docker cp docs/evidence/P13-LMS-CODE-006/http.php "$CONTAINER:/tmp/qa006.php"
    for mode in theme plugin both; do
      docker exec "$CONTAINER" php /tmp/switch.php "$mode"
      node "$QA/panel.cjs" "$CONTAINER"
      docker exec "$CONTAINER" php /tmp/cross.php "$mode"
      docker exec "$CONTAINER" php /tmp/roles.php
      docker exec "$CONTAINER" php /tmp/qa006.php
    done

۱۲ درخواست پنل روی یک رکورد مشترک با ترتیب 200، 404 خاموش، 404 بدون SKU، 200 بازیابی در هر سه نصب. ۱۹۵ بررسی نقش و ۴۸ درخواست 006 با خروجی صفر. Gradle آفلاین 011 روی مبنا موفق شد. Plugin Check طبق 013 روی 7.2 برای AcademyPanel یافته‌ای نداشت. کل بسته ۳۸ خطا و ۴۴۶ هشدار دارد. مرجع CI نسخهٔ دیگری از وردپرس است و پذیرش انتشار جداست.

در Chrome روی هر سه نصب، صدور کوکی آزمایشی در محیط ایزوله و اجرای فرم با درخواست HTTP به Apache، ایجاد، ویرایش، درس، آزمون، ثبت دسترسی، انتشار دو دوره، ویرایش مدرس، عدم دسترسی مدرس به دوره دیگر و دانشجو به پنل، رد آزمون بدون کلید با 400 و حفظ نسخهٔ قبلی، بازگشت به پیش‌نویس و انتقال به زباله‌دان موفق بود. ۱۱۱ تست 027 همگی موفق بودند. یک اجرای قبلی با redirect غیرمنتظره قطع شد که در اجرای کامل بعدی بازتولید نشد. برای عبور از محدودیت redirect در relay مرورگر، نشانی 303 با location.replace دنبال شد. درخواست فایل‌های جانبی مدیریت مسدود بود. بررسی ظاهر پوستهٔ مدیریت و نصب ارتقای واقعی در این اجرای کارکردی پوشش داده نشد. خاموشی و بازیابی طبق معیار کارت آزموده شد. بازگشت با برگرداندن بسته‌های قبلی و حفظ وضعیت و متادیتای دوره‌ها.
