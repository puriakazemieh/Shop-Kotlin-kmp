# تصمیم فنی فاز ۱۴ · IN_REVIEW

Codex، ۳۱ دسامبر ۲۰۲۶، مبنا 5a1e9513. [ADR 043](../../architecture/adr/ADR-043-CLINIC-BOUNDARIES.md) با کاتالوگ JSON، EntitlementSchema و ADR 038 تطبیق داده شد. حقوق معرفی مستقل و جداسازی پرونده از جلسه هنوز به تغییر کد نیاز دارد. نسخه فنی آماده بازبینی مالک و مسئول بالینی با دامنه مصوب است.

از ریشه KMP برای هر یک از data-039 و resolver-040 اجرا شد.

    docker run --rm --network none -v "$PWD/wordpress:/app/wordpress:ro" -v "$PWD/docs/contracts:/app/docs/contracts:ro" -w /app --entrypoint php wordpress:php8.3-apache wordpress/packages/carmilla-core/tests/test-entitlement-$t.php

در اولین اجرا data-039 هنگام بارگذاری LessonMedia به دلیل نبود add_action در CLI پیش از آزمون شکست خورد. با تعریف ثبت رویداد فقط در آزمون مستقل، ۶۴ بررسی اصلی و هفت کنترل جدید شامل منع جلسه و پرونده در خرید نوبت و سازگاری چهار نام قدیمی و بسته با JSON موفق شد. resolver-040 نیز ۶۴ قبولی داشت. Gradle آفلاین با مخزن محلی Android و :core:data:jvmTest --tests '*ClinicOperationalGuardTest' --tests '*PsychTestOperationalGuardTest' موفق با ۹ قبولی و صفر پرش بود.

آزمون کاتالوگ، گواه اجرای کنترل رابطه یا ارتقا نیست. بازبین باید برای هر ردیف حقوق، مالک، خواننده و بازه نگهداری را با نسخه قرارداد تطبیق دهد. بدون تأیید نگهداری، جمع‌آوری واقعی مسدود بماند. تصمیم و آزمون قابل بازگشت‌اند و تغییری در زمان اجرای محصول انجام نشد.
