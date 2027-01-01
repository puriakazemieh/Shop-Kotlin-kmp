# آزمون مستقل لاگ، ۳۰ دسامبر ۲۰۲۶

مبنا e94e6150. در PHP 7.4 حالت موفقیت با تابع تعریف‌نشدهٔ str_contains شکست می‌خورد. با strpos و مقایسهٔ سخت‌گیرانه، تطبیق از موقعیت صفر نیز درست است. مسیر ارسال واقعی تغییر نکرد.

از ریشهٔ مخزن با IMAGE برابر php:7.4-cli و wordpress:6.4.3-php8.1-apache و MODE برابر success و failure، هر چهار اجرا PASS و کد صفر دادند.

```sh
docker run --rm --network none -v "$PWD/wordpress:/app:ro" "$IMAGE" php /app/carmilla-bridge/tests/smoke-integration-log-redaction.php "$MODE"
```

این آزمون آداپتور ساختگی دارد و هیچ پیامی ارسال نمی‌کند.
