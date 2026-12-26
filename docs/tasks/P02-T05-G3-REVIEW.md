# P02-T05-G3-REVIEW — بازبینی موردی ۳۲ هشدار `G3-PAYMENT-OUTBOX`

- **وضعیت:** `BLOCKED`
- **نوع:** `AI`
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G7-REVIEW` (`DONE`) + دسترسی به `WooCommerce` فعال در کانتینر Docker
- **مانع دقیق:** `test-payment-regression-matrix-021.php` نیاز به `WooCommerce` فعال دارد (`Call to undefined function wc_create_order()`). دانلود از `downloads.wordpress.org:443` پس از ۴ بار تلاش با خطای `curl: (35) OpenSSL SSL_connect: SSL_ERROR_SYSCALL` شکست خورد.
- **شواهد تطبیق سورس (۳۲ ردیف بدون اختلاف خط/ستون):** [summary.md](../evidence/P02-T05-G3-REVIEW/summary.md) و [docker_test_report.json](../evidence/P02-T05-G3-REVIEW/docker_test_report.json).
