# 033C، ساخت از SKU

۲۰۲۶/۱۲/۳۱، Codex، macOS، Node و unzip از ریشه مخزن. قبل از اصلاح، resolveSkuClosure با sku_theme_base و sku_clinic_therapists خطای Unknown SKU داشت. اکنون sku_clinic نام قدیمی رزرو است. پرونده بدون جلسه و جلسه بدون نوبت پیش از ساخت خطا می‌دهند.

- node tools/wordpress-packaging/test-sku-packager.cjs با ۴۲ موفق و صفر شکست.
- node tools/wordpress-packaging/test-clinic-packager.cjs با هشت ZIP، تطبیق موجودی با فایل داخل هر بسته، نبود psych.tests، دو آزمون نام قدیمی و چهار رد وابستگی ناقص. خروجی‌ها پس از آزمون پاک شدند. نصب و رابط در کارت مادر است. بازگشت با توقف ساخت و برگرداندن این کامیت.

```text
theme clinic.therapists f560bd6c57af3402794b151f767f380f3bdb358ee0ae47dbb45fc389c35507c4
theme clinic.booking,clinic.therapists 040b280eb68351a260f1ee52216ea853a18d329942591c6d336ca871d685f120
theme clinic.booking,clinic.consultation,clinic.therapists 3766fcbe370300961a6ce5c08dd37e31e4ed6ddaca3c7a66c4611c0a69038aaf
theme clinic.booking,clinic.consultation,clinic.records,clinic.therapists bc5e3183e0a0b91259dc91643c2be6e739921e54912fe57697d5b15828553ee1
plugin clinic.therapists 0674e07ca140da0c5ef44cdecf7b72bbe306540b6c584b42bcda27de3b016e23
plugin clinic.booking,clinic.therapists 383dc1977f657539f727d51aa18a0ee8ee08a4d97e7f4c70397dcf74f0fcfdd6
plugin clinic.booking,clinic.consultation,clinic.therapists 2cc1abaac2ed3a91bb30566b7fd7b03fbab1b13f5471fb3e012c118e149bd70f
plugin clinic.booking,clinic.consultation,clinic.records,clinic.therapists ee0b26117078969958f1681f6625676177ce58d86910b79257df308155635d67
```
