# P11-ANDROID-CODE-009B

Codex، ۲۰۲۶/۱۲/۳۰، مبنای efc17281. CartOrderService نوع کالا را از محصول و والد می‌خواند و ورودی جعلی سطر را نادیده می‌گیرد. برای خدمت live فقط وقتی فروشنده یک‌به‌یک و فاقد بازپخش بودن را احراز کرده باشد، متای خصوصی `_carmilla_live_1to1_no_replay=yes` روی محصول دارای `_carmilla_item_kind=live` قابل استفاده است. دانلودی بر آن اولویت دارد. نوع ناشناخته تأیید نمی‌شود.

روی Docker با شبکهٔ داخلی موقت، WordPress 7.2، PHP 8.3، MariaDB 10.11 و WooCommerce 8.5.2، بستهٔ مشترک را در /core فقط خواندنی mount کردیم. فقط در دیتابیس دورریختنی، پس از فعال کردن ووکامرس این فرمان روی مبنا خروجی ۱ و پس از تغییر ۰ داد.

    CARMILLA_009B_DISPOSABLE=yes HTTP_HOST=localhost php /core/tests/test-cart-kind-009b.php

برای آزمون HTTP از یک mu-plugin موقت استفاده شد. WooCommerceAdapter، PaymentPolicyRouter، CartOrderService، RestInfrastructure و CartOrderRestController واقعی بارگذاری و register_routes کنترلر روی rest_api_init ثبت شد. از همان کانتینر با wp_remote_get به http://127.0.0.1/?rest_route=/carmilla/v1/api/cart درخواست فرستادیم. ناشناس 401، سپس برای کاربر حاصل از گزینهٔ qa_cart_009b با کوکی logged_in و nonce وردپرس 200 گرفتیم. به ترتیب physical، digital، digital، live، unknown، digital، digital و live_1to1_no_replay برگشت. ۱۶ واحد و مبلغ ۱۶۰۰ در آزمون سرویس و HTTP حفظ شد. هر دو فایل با php -l در 7.4 و 8.3 موفق بودند. داده، volume و شبکه حذف شد.

محدود به سرویس مشترک و REST واقعی در محیط آزمون. آزمون نصب هر سه بسته، تأیید تجاری خدمت و Play Console جداست. تغییر UI یا مهاجرت ندارد. بررسی راهنمای Plugin Check هیچ‌یک از چهار گروه استثنا را در این تغییر درگیر نکرد. بازگشت با revert همین کامیت، کلاینت Play در نبود نوع، خرید را متوقف می‌کند.
