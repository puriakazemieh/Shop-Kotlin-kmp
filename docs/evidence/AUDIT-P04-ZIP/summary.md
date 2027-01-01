# بسته مستقل و هم‌زیستی قالب و افزونه، ۲۰۲۶-۱۲-۳۰

در نصب هم‌زمان روی WordPress 6.4.3 و WooCommerce 8.5.2 با Elementor غیرفعال، آزمون 015 یک شکست داشت. تغییر عمومی آخرین آرگومان حتی strpos در WooCompat را تغییر می‌داد. آزمون جدید پیش از اصلاح در Adapter/WooCompat شکست خورد. تغییر دامنه اکنون محدود به فراخوانی‌های ترجمه با رشته ثابت است. node tools/wordpress-packaging/test-sku-packager.cjs پس از اصلاح ۴۲/۴۲ گذشت.

برای تکرار روی Docker موقت، با assemble-sku-zip.cjs برای هر host از theme و plugin بسته sku_<host>_base همراه sku_commerce,sku_academy,sku_clinic_booking,sku_builder_android بسازید. پس از inventory.py و نصب دو ZIP، سه حالت قالب تنها، افزونه تنها و هر دو را فعال کنید. در هر حالت Woo فعال و چهار تست PHP زیر از packages/carmilla-core/tests با WP واقعی اجرا شدند. هر سه حالت ۶۴ از ۶۴ گذشتند. این بررسی مستقل از گیت Plugin Check است.

- p04-theme-privacy-retention-013 Results: Total: 21 / Passed: 21 / Failed: 0
- p04-theme-woo-hpos-blocks-015 Results: Total: 14 / Passed: 14 / Failed: 0
- p04-theme-cart-order-026b Cart & Order 026B QA: 12 passed, 0 failed.
- p04-theme-builder-jobs-033a P04-WORDPRESS-CODE-033A: 17 passed, 0 failed.
- p04-plugin-privacy-retention-013 Results: Total: 21 / Passed: 21 / Failed: 0
- p04-plugin-woo-hpos-blocks-015 Results: Total: 14 / Passed: 14 / Failed: 0
- p04-plugin-cart-order-026b Cart & Order 026B QA: 12 passed, 0 failed.
- p04-plugin-builder-jobs-033a P04-WORDPRESS-CODE-033A: 17 passed, 0 failed.
- p04-both-privacy-retention-013 Results: Total: 21 / Passed: 21 / Failed: 0
- p04-both-woo-hpos-blocks-015 Results: Total: 14 / Passed: 14 / Failed: 0
- p04-both-cart-order-026b Cart & Order 026B QA: 12 passed, 0 failed.
- p04-both-builder-jobs-033a P04-WORDPRESS-CODE-033A: 17 passed, 0 failed.
