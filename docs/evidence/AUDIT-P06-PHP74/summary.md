# بازآزمایی سازگاری PHP، ۳۰ دسامبر ۲۰۲۶

مبنا 2e25f18f. در Docker، اتصال wordpress به /app به صورت فقط‌خواندنی، بدون شبکه. تنها خطای lint سه مسیر محصول، نحو پارامتر ارتقایافتهٔ سازندهٔ WP_Error آزمایشی در خط ۱۸ بود. پس از تعریف صریح دو فیلد، هر دو اجرای زیر در php:7.4-cli و wordpress:6.4.3-php8.1-apache با کد صفر پاس شدند.

```sh
cd /app
php packages/carmilla-core/tests/smoke-message-secret-key.php keyless
php packages/carmilla-core/tests/smoke-message-secret-key.php keyed
```

در PHP 7.4 بازبینی نحوی زیر کد صفر داد. این تست، تست تحویل بیرونی پیام نیست.

```sh
find packages/carmilla-core carmilla-bridge carmilla-theme -name '*.php' -type f -not -path '*/vendor/*' -print0 | xargs -0 -P 4 -n1 php -l
```

تعداد فایل‌های بررسی‌شده: 441
