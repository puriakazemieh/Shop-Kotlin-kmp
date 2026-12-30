# بررسی قرارداد آموزش

Codex، ۳۱ دسامبر ۲۰۲۶، c82737b4، [پیشنهاد نسخهٔ ۱](../../architecture/adr/ADR-042-ACADEMY.md). روی [دو بستهٔ 025](../P12-CLIENT-HOST-ADAPTER-025/summary.md) بدون مجوز آموزش ابتدا ۳ شکست از ۱۶ در کاتالوگ داشتیم. به claims آزمایشی sku_academy و به تنظیمات چهار قابلیت ADR را افزودیم. فایل‌های test-course-*027*.php از wordpress/packages/carmilla-core/tests را به /tmp کانتینر کپی کردیم. برای theme و plugin و both پس از php /tmp/switch.php با همان آرگومان، سه فرمان زیر هر بار با خروجی صفر تمام شدند.

    php /tmp/test-course-catalog-027.php
    php /tmp/test-course-enrollment-027a.php
    php /tmp/test-course-quiz-027b.php

برای هر میزبان ۱۶، ۱۰ و ۱۱ قبولی، مجموع ۱۱۱. REST داخلی و سرویس فعلی بررسی شدند. تأیید بازبین مسئول دربارهٔ انطباق جدول با SKU، سیاست بازپرداخت و گواهی باز است. مهاجرت و اجرای Spring جزو این نتیجه نیستند. بازگشت با revert سند است.
