# ثبت تصمیم صریح مالک — پذیرش ۲۱۵ استثنای مستند `Plugin Check` (`P02-T05`)

- **شناسهٔ مصوبه:** `P02-T05-OWNER-APPROVED-215-20261226`
- **تاریخ تأیید:** ۲۶ دسامبر ۲۰۲۶ (`2026-12-26`)
- **کامیت مرجع (`sourceCommit`):** `c69653db7f70394f1ccfb5886981802732dfd17a`
- **جدول مرجع اولیه (`directquery_review_table.json`):** `SHA-256: dbab5e5827bfac1182c2a4f17ad250288f40cada7fe39c1e2658e528e2cbc66e`
- **گزارش خام هم‌نسخه (`plugin-check-current.txt.gz`):** `SHA-256: 5545a2c61762086b2c15490094685dcbecb4f8e451ede84e1069417ac9f9cb56`
- **فایل فهرست مصوب نهایی:** [approved-findings.json](approved-findings.json)
- **هش `SHA-256` فهرست مصوب نهایی (`MANIFEST_SHA256`):** **`81436f6aa9fed054d45e56ddc2358291aad73ae88c357103e5d8c8fd626b07c0`** *(متمایز از هش جدول مرجع اولیه)*
- **وضعیت `P02-T05`:** **همچنان باز (`[ ]`)** — تا تعیین تکلیف ۱۰۸ یافتهٔ خارج از این تأیید و اجرای سبز نهایی `ktlint` و `WordPress Plugin Check` روی یک SHA در PR `#37`.

---

## ۱. متن تصمیم مالک و شمارش مصوب

مالک به‌صورت صریح پذیرش **`215` استثنای مستند `Plugin Check`** را بر مبنای کامیت `c69653db` و شواهد واقعی Docker تأیید کرد:

| گروه | تعداد مصوب | مسیر شواهد |
| :--- | :---: | :--- |
| **`G9-USER-INTEGRITY-DELETION`** | **`17`** | [decision.md](../P02-T05-G9-REVIEW/decision.md) + [summary.md](../P02-T05-G9-OPEN6/summary.md) |
| **`G1-PAYMENT-LOCK`** | **`23`** | [summary.md](../P02-T05-G1-REVIEW/summary.md) |
| **`G5-PAYMENT-SETTLEMENT`** | **`16`** | [summary.md](../P02-T05-G5-REVIEW/summary.md) |
| **`G7-PAYMENT-SCHEMA-DDL`** | **`21`** | [summary.md](../P02-T05-G7-REVIEW/summary.md) |
| **`G4-PAYMENT-REFUND`** | **`28`** | [summary.md](../P02-T05-G4-REVIEW/summary.md) |
| **`G3-PAYMENT-OUTBOX`** | **`32`** | [summary.md](../P02-T05-G3-REVIEW/summary.md) |
| **`G2-PAYMENT-RECON`** | **`34`** | [summary.md](../P02-T05-G2-REVIEW/summary.md) |
| **`G6-PAYMENT-CHECKOUT-CALLBACK`** | **`34`** | [summary.md](../P02-T05-G6-REVIEW/summary.md) |
| **`G8-CLINIC-BOOKING-LOCK` (فقط مسیر `book()`)** | **`10`** | [summary.md](../P02-T05-G8-REVIEW/summary.md) |
| **مجموع کل** | **`215`** | — |

### شناسه‌های دقیق ۱۰ مورد مصوب `G8-CLINIC-BOOKING-LOCK` (مسیر `AppointmentBookingService::book()`)
`DQ-200`, `DQ-201`, `DQ-202`, `DQ-203`, `DQ-204`, `DQ-205`, `DQ-206`, `DQ-207`, `DQ-208`, `DQ-209`

---

## ۲. شرط بازبینی / حذف

> تغییر منطق تراکنش، ماشین حالت پرداخت، ساختار schema، سیاست حذف کاربر یا جایگزینی جدول اختصاصی.

---

## ۳. یافته‌های خارج از این تأیید (`108` مورد — همچنان باز در گیت)

- **`32` مورد باقی‌ماندهٔ `G8-CLINIC-BOOKING-LOCK`** (خارج از مسیر `book()` در `AppointmentBookingService.php` و `class-cb-clinic-controller.php`)
- **`76` مورد باز قبلی:** `G10-OWNERSHIP-INDEX-MIGRATION` (`29`)، `G11-OTHER-DIRECTQUERY` (`8`)، `OTHER-META-QUERY` (`35`)، `OTHER-I18N` (`2`)، `OTHER-CONST` (`2`)

---

## ۴. محدودیت‌های رعایت‌شده در گیت

- پذیرش‌های تاریخی `59f4b4fb` (`315` ردیف `plugin-check-baseline.json` + `3` ردیف `P02-CI-CODE-010C3C4D`) عیناً حفظ شده‌اند.
- مسیر پذیرش دفترچه‌های `423` موردی (`P02-T05-PC-DISPOSITIONS-20261222`) و `323` موردی (`P02-T05-ARCH-DISPOSITIONS-20261222`) **غیرفعال** مانده است.
- گیت `tools/code-quality/check_plugin_check_baseline.cjs` هنگام بارگذاری فهرست ۲۱۵ موردی، **`SHA-256`**، **ساختار**، **شمار (`215`)**، **یکتایی شناسه‌ها و کلیدها** و تطابق دقیق **مسیر، خط، ستون، قاعده، پیام و شدت** را بررسی می‌کند.
