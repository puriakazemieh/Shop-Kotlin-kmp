# P03-MANIFEST-CODE-011B — client امن remote manifest

- Status: TODO
- Owner: AI
- Depends on: P03-MANIFEST-CODE-011A
- Blocks: P03-MANIFEST-CODE-011C
- Size: M

## هدف

client دریافت manifest tenant با timeout، ETag و decode/validation fail-closed افزوده شود؛ remote manifest فقط featureها را کاهش می‌دهد و origin یا ceiling را تغییر نمی‌دهد.

## محدودهٔ مجاز

`core/**`، `composeApp/**` و `docs/**`.

## پذیرش

- پاسخ invalid، schema ناشناخته، backend یا tenant ناهماهنگ به local fallback منتهی شود.
- ETag و timeout در test پوشش داده شوند.
- Evidence در `docs/evidence/P03-MANIFEST-CODE-011B/` ثبت شود.

## تکمیل

**بازگشایی در ۲۶ دسامبر ۲۰۲۶ — وضعیت جاری `TODO`**

اعتبارسنجی schema، backend، tenant و حالت میزبان پیاده شده است. فیلد `integrity` خوانده می‌شود ولی اعتبار امضا بررسی نمی‌شود و `issuedAt`، `expiresAt` و `minimumAppVersion` در پذیرش پاسخ به کار نمی‌روند. این بخش باید با قرارداد ADR-004 و `P03-T07` تطبیق داده شود.

[شواهد بازبینی جاری](../evidence/P02-P03-STATUS-AUDIT-20261226/summary.md). رکورد زیر سابقهٔ ارزیابی قبلی است.

- Commands and exit codes: `.\gradlew.bat --no-daemon :core:config:capabilities:jvmTest` (exit 0, BUILD SUCCESSFUL).
- Evidence paths: `docs/evidence/P03-MANIFEST-CODE-011B/summary.md`.
- Final status: DONE
