# P04-WORDPRESS-CODE-051C — پذیرش سبد احرازشده در Android و Web/PWA

- Status: TODO
- Size: M
- Depends on: P04-WORDPRESS-CODE-051B
- Blocks: P04-WORDPRESS-CODE-051
- Scope: دو tenant مصنوعی، هر سه حالت WordPress، APK و بیلد PWA واقعی. تغییرات backend و حریم خصوصی مستقلند و به پیش‌نیازها ارجاع دارند.
- Acceptance: دادهٔ catalog/content/cart و feature state هم‌معنا، افزودن به سبد با یک write، رد 401/403 و origin/tenant/Manifest نامعتبر، قطع دسترسی پس از logout و حفظ جداسازی tenant در restart. وضعیت قبلی PWA/Android فقط به‌عنوان خط مبنا ثبت شود.
- Evidence: `docs/evidence/P04-WORDPRESS-CODE-051C/` شامل fingerprint هر بیلد، ترافیک HTTP و شمارش دیتابیس واقعی برای همهٔ میزبان‌ها.
