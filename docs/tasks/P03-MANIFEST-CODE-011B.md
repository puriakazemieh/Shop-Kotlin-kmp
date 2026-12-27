# P03-MANIFEST-CODE-011B — client امن remote manifest

- Status: DONE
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

## بازبینی و تکمیل — ۲۷ دسامبر ۲۰۲۶

- وضعیت جاری: `DONE`. اعتبارسنجی `ManifestIntegrity` (`Ed25519`، `keyId`، طول و canonical JSON بدون افشای امضا)، بازهٔ زمانی `issuedAt`/`expiresAt` (با پارسر خالص ISO-8601) و `minimumAppVersion` (`SemVer`) در `RemoteFeatureManifestClient.kt` پیاده و با تست‌های مثبت/منفی تأیید شدند (`RemoteFeatureManifestClientTest`: **۷/۷ پاس**، کامپایل JVM/JS: `exit 0`).
- شواهد: [summary-20261227.md](../evidence/P03-MANIFEST-CODE-011B/summary-20261227.md)
