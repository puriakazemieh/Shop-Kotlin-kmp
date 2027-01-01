# بازآزمایی نشست و رخداد حذف، ۲۰۲۶-۱۲-۳۰

مبنای KMP برابر `1b7d99b3` روی macOS، Docker، WordPress 6.4.3 با PHP 8.1.27 و MariaDB 10.6. هر ۱۰ فایل زیر در اجرای نهایی با کد صفر تمام شدند.

| smoke-…-real-wp.php در wordpress/carmilla-bridge/tests | نتیجه |
|---|---|
| web-login، web-refresh-logout | ۲۱ و ۱۷ بررسی بدون شکست |
| web-session-migration، web-session-wp-adapter | ۱۶ و ۷ بررسی بدون شکست |
| web-registration، auth-error-contract | ۵ و ۴ بررسی بدون شکست |
| deletion-incident-notice، deletion-incident-store | ۹ و ۳۳ بررسی بدون شکست |
| deletion-incident-runtime، deletion-incident-observer | پیام موفقیت نهایی، شامل هشدار مدیر و تشخیص شکست ذخیره‌سازی |

## بازتولید

طبق شاخه‌های Run disposable real WordPress smoke در `.github/workflows/wordpress-integration.yml` برای هر خانواده یک MariaDB موقت بدون پورت عمومی با پایگاه و کاربر مصنوعی همان fixture بسازید. تصویر `wordpress:6.4.3-php8.1-apache` را در فضای شبکهٔ همان کانتینر و با Bridge فقط خواندنی در هر دو مسیر /work و /bridge اجرا کنید.

- برای شش آزمون ورود، تمدید و رخداد از دستور زیر با نام آزمون به جای NAME استفاده شد.

```sh
CARMILLA_LOGIN_DISPOSABLE=yes CARMILLA_LOGIN_TEST_PREFIX="qa_$(openssl rand -hex 6)_" CARMILLA_LOGIN_WP_ROOT=/usr/src/wordpress php /work/tests/smoke-NAME-real-wp.php
```

- برای دو آزمون نشست پیشوند متغیرها CARMILLA_ADAPTER و دیتابیس fixture همان گروه بود.
- دو آزمون ثبت‌نام و قرارداد خطا در نصب مستقل /var/www/html با فعال‌سازی Bridge، کلید تصادفی موقت وردپرس و `CARMILLA_LOGIN_DISPOSABLE=yes php wp-content/plugins/carmilla-bridge/tests/smoke-NAME-real-wp.php` اجرا شدند. در تلاش اول مسیر نصب، نگاشت /bridge و کلید معتبر کامل نبودند. پس از اصلاح محیط، آزمون‌های متأثر تکرار شدند. کانتینرهای موقت حذف شدند.

این نتیجه رفتار PHP، hookها و پایگاه آزمایشی را پوشش می‌دهد. آزمون مرورگر چندتب، تحویل ایمیل بیرونی، بازیابی خودکار و سایر نسخه‌های PHP را پوشش نمی‌دهد. پذیرش تاریخی مالک در P00-PROGRAM-GATE-019 و دامنهٔ تعویق C02J تغییر نکرد. تأیید تجاری مشترک در P00-QA-MANUAL-018/business-validity-20261014.md مورخ ۲۰ اکتبر محدود به baseline است.
