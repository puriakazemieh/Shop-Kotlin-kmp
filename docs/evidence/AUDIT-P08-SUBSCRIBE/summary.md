# اشتراک واقعی و لغو، ۳۰ دسامبر ۲۰۲۶

مبنا f228cd96 و خروجی کامل وب cb8aefc1 روی macOS و Chrome 159. از ریشهٔ مخزن، توزیع production را با python3 -m http.server 18771 --bind 127.0.0.1 --directory composeApp/build/dist/js/productionExecutable اجرا کنید. در ترمینال دوم node docs/evidence/AUDIT-P08-SUBSCRIBE/subscribe.cjs با اتصال مرورگر به سرویس اشتراک، کد صفر داد.

[نتیجه](results.txt) مربوط به دو پروفایل خالی مجزا و کلید موقت مستقل در حافظه است. فقط مجوز مرورگر از CDP تعیین شد. در حالت رد هیچ اشتراکی ایجاد نشد. در حالت مجاز Chrome یک اشتراک واقعی با endpoint HTTPS و کلید مورد انتظار ساخت. پس از لغو، getSubscription تهی بود و لغو دوباره موفق شد. هیچ کلید یا نشانی اشتراکی ذخیره نشد. اسکریپت Compose برای تفکیک آزمون API بار نشد. این آزمایش ارسال پیام و ثبت در سرور عملیاتی را پوشش نمی‌دهد.
