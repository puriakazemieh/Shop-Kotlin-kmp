# P02-T05-G4-REVIEW — بازبینی موردی ۲۸ هشدار `G4-PAYMENT-REFUND`

- **وضعیت:** `BLOCKED`
- **نوع:** `AI`
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G7-REVIEW` (`DONE`) + دسترسی به `WooCommerce` فعال در کانتینر Docker
- **مانع دقیق:** `test-zarinpal-refund-reverse-011.php` نیاز به `WooCommerce` فعال دارد (`FAIL: WooCommerce must be active in test container.`). دانلود از `downloads.wordpress.org:443` پس از ۴ بار تلاش با خطای `curl: (35) OpenSSL SSL_connect: SSL_ERROR_SYSCALL` شکست خورد و فایل ZIP/volume محلی WooCommerce در دسترس نیست.
- **شواهد تطبیق سورس (۲۸ ردیف بدون اختلاف خط/ستون):** [summary.md](../evidence/P02-T05-G4-REVIEW/summary.md) و [docker_test_report.json](../evidence/P02-T05-G4-REVIEW/docker_test_report.json).
