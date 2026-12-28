# جداسازی کش Service Worker در PWA

آزمونگر Codex، مبنا `1dcd9885`، Chrome `153.0.8010.36` روی ویندوز. سه برنامه روی سه scope یک origin آزمایشی HTTP روی loopback نصب شدند. دو برنامه worker وردپرس با همان `tenantId` تولیدی داشتند و برنامهٔ سوم worker Spring بود. در خط مبنا دو scope وردپرس یک cache مشترک ساختند، فعال‌سازی Spring کش وردپرس را پاک کرد و درخواست کاتالوگ از Cache Storage یک برنامهٔ دیگر پاسخ گرفت. [نتیجهٔ مبنا](cache-before.json)

نسخهٔ اصلاح‌شده نام کش را از tenant، پروفایل، scope ثبت و revision می‌سازد. lookup فقط کش همان worker را می‌خواند. فعال‌سازی نسخهٔ جدید فقط revisionهای قدیمی همان namespace را حذف می‌کند. کش‌های بدون scope نسخهٔ قدیمی در این تغییر خوانده یا حذف نمی‌شوند، چون مالکیت scope آن‌ها قابل تعیین نیست. [مرجع گزینهٔ `cacheName` در API مرورگر](https://developer.mozilla.org/en-US/docs/Web/API/CacheStorage/match)

هر شش بررسی در Chrome پاس شدند. دو scope وردپرس کش جدا داشتند. فعال‌سازی Spring کش آن‌ها را حفظ کرد، درخواست واقعاً از شبکه پاسخ گرفت و ارتقای WP-A از `v13` به `v14` فقط `v13` خود آن را حذف کرد. Chromium تا پایان event فعال‌سازی صبر کرد و سپس نتیجه خوانده شد. [نتیجهٔ نهایی](cache-after.json)

```powershell
.\gradlew.bat --offline --no-daemon --max-workers=2 --console=plain '-Pkotlin.compiler.execution.strategy=in-process' :composeApp:generatePwaFiles :composeApp:compileKotlinJvm :composeApp:compileKotlinJs
$env:E2E_BROWSER_CHANNEL='chrome'
node docs/evidence/P08-PWA-CODE-005/verify-cache-isolation.cjs .artifacts/P08-PWA-CODE-005/baseline
node docs/evidence/P08-PWA-CODE-005/verify-cache-isolation.cjs
node node_modules/@playwright/test/cli.js test --config=playwright.config.cjs --project=fake-desktop --project=fake-mobile tests/e2e/tenant-cache.spec.cjs tests/e2e/sw-lifecycle.spec.cjs
```

Gradle و آزمون نهایی exit `0` و خط مبنا exit `1` داشتند. Playwright روی دسکتاپ و نمای موبایل ۸ نتیجهٔ موفق گزارش کرد. دو مورد مربوط به اعلان update در harness قدیمی، placeholder بودند. پذیرش تغییر revision را آزمون مستقیم مرورگر بالا اثبات کرد. GitNexus برای `generatePwaFiles` ریسک `CRITICAL`، ۹۲ مورد متأثر و دو جریان نمایه‌شده گزارش کرد. خروج از نشست در کارت `P08-PWA-CODE-008` بررسی می‌شود. [خروجی رگرسیون Playwright](related-e2e.txt)
