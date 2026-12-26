# P02-T05-G6-REVIEW — بازبینی موردی ۳۴ هشدار `G6-PAYMENT-CHECKOUT-CALLBACK`

- **وضعیت:** `BLOCKED`
- **نوع:** `AI`
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G7-REVIEW` (`DONE`) + دسترسی به `WooCommerce` فعال در کانتینر Docker
- **مانع دقیق:** `test-payment-security-sec-023.php` نیاز به `WooCommerce` فعال دارد (`Class "WC_Product_Simple" not found`). دانلود از `downloads.wordpress.org:443` پس از ۴ بار تلاش با خطای `curl: (35) OpenSSL SSL_connect: SSL_ERROR_SYSCALL` شکست خورد.
- **شواهد تطبیق سورس (۳۴ ردیف بدون اختلاف خط/ستون):** [summary.md](../evidence/P02-T05-G6-REVIEW/summary.md) و [docker_test_report.json](../evidence/P02-T05-G6-REVIEW/docker_test_report.json).
