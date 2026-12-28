# تولید BuildSpec وب و PWA

ورودی `-PcarmillaWebBuildSpecFile=<path>` یک JSON عمومی است. `schemaVersion`، `environment` (`release` یا `fixture`)، `platform` (`WEB` یا `PWA`)، `sku`، `tenantId`، `backend` و `features` را می‌گیرد. فیلدهای backend شامل `kind`، `apiRoot`، `assetRoot`، `allowedAuthHosts` و `manifestPath` هستند. برند و سقف کامپایل از SKU اپ در کاتالوگ فعلی خوانده می‌شوند. نوع backend از ورودی صریح می‌آید و به انتخاب برند وابسته نیست.

خروجی شامل `app-config.json` در منابع JS و همان JSON به‌صورت ثابت تولیدشده در Kotlin است. ورودی release باید HTTPS روی hostname معتبر باشد. fixture صریح به loopback محدود است. hostname API باید در allowlist باشد و قابلیت درخواستی باید در سقف SKU حاضر باشد. این ورودی‌ها برای تولید artifact هستند. اتصال bootstrap و پذیرش سایت واقعی در کارت‌های B و C انجام می‌شوند.

با Gradle از ریشهٔ مخزن، `generatePwaFiles` روی خط مبنا exit `0` داشت و config مستقل Web BuildSpec تولید نکرد. آزمون جدید با دو tenant و یک برند ثابت، WordPress و Spring را با SHA متفاوت ساخت. `compileKotlinJs` روی ورودی WordPress با exit `0` تمام شد. fixture loopback پذیرفته شد. backend نامعتبر، HTTP در release، نبود hostname API در allowlist و قابلیت خارج از سقف رد شدند. پس از بازگشت به build بدون ورودی، فایل و هویت tenant قبلی باقی نماندند. [نتیجهٔ ۸ بررسی](verification.json)

```powershell
pwsh -NoProfile -File docs/evidence/P08-PWA-CODE-003A/verify-web-build.ps1
```

تصمیم‌های اجرایی این کارت شامل نگه‌داشتن کاتالوگ SKU به‌عنوان مرجع برند و سقف، ورودی فایل صریح برای انتخاب tenant و backend و حفظ build پیش‌فرض توسعه بود. GitNexus در worktree `kmp-shop`، نمایهٔ `2cbfc001`، مسیرهای `generateProductSpecs` و `generatePwaFiles` را `CRITICAL` با ۱۵۳ ارجاع و صفر جریان نمایه‌شده گزارش کرد. تغییر به تولید مستقل JS و ورودی اختیاری محدود است.
