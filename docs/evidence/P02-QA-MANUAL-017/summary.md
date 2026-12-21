# Evidence Summary: P02-QA-MANUAL-017

- **Task**: P02-QA-MANUAL-017 — smoke کامل رفتار قبل/بعد Foundation
- **Date**: 2026-12-21
- **Status**: **DONE**
- **Allowed Scope**: `composeApp/**`, `core/**`, `feature/**`, `wordpress/**`, `docs/**`
- **Dedicated Isolated Emulator**: `Pixel_9_Pro_XL` (`emulator-5558`, `-no-snapshot -read-only`, Android 35 API 35 — zero interference with `emulator-5554` or physical device `TK111200001`).

---

## 1. Builds Under Comparison (Real Fingerprints)

| Build | Commit | APK Path | Size | SHA-256 |
|---|---|---|---|---|
| **PRE-Foundation** | `936674eb` (worktree `.artifacts/wt-pre-foundation-936674eb`) | `composeApp/build/outputs/apk/carmila/debug/composeApp-carmila-debug.apk` | `31,589,063` bytes | `7fe9d34dd8c69fed48b5944c096125f1ac6d5c394313885cbc3f423d5e3948e3` |
| **POST-Foundation** | `ae512a38` (`androidApp` shell) | `androidApp/build/outputs/apk/carmila/debug/androidApp-carmila-debug.apk` | `32,351,258` bytes | `fafaa94d9becbca968d7cc8b33f398ca5292dcbf3f5902a828ff3d0e813d11a2` |

Both APKs were built with `-PcarmillaApiBase=http://10.0.2.2:8080`.

---

## 2. Pre-Foundation (`936674eb`) Observed Result
- Command: `node docs/evidence/P02-QA-MANUAL-017/run_full_5journey_comparison.cjs --label=pre --apk=.artifacts/wt-pre-foundation-936674eb/composeApp/build/outputs/apk/carmila/debug/composeApp-carmila-debug.apk`
- Observed behavior: **Immediate crash on cold boot** back to launcher (`["Mon, Dec 21","Play Store",...,"Carmilla"]`).
- Verbatim `logcat -s AndroidRuntime:E` root cause:
```text
FATAL EXCEPTION: main
org.koin.core.error.InstanceCreationException: Could not create instance for '[Factory: 'com.kazemieh.main.MainViewModel']'
Caused by: org.koin.core.error.InstanceCreationException: Could not create instance for '[Singleton: 'com.kazemieh.data.local.TokenManager']'
Caused by: java.lang.IllegalStateException: createSettings() needs Context. Use createSettings(context) instead or inject Settings from Koin.
    at com.kazemieh.data.local.SettingsFactory_androidKt.createSettings(SettingsFactory.android.kt:11)
    at com.kazemieh.data.local.TokenSettingsFactory_androidKt.createTokenSettings(TokenSettingsFactory.android.kt:5)
```
- Evidence: `docs/evidence/P02-QA-MANUAL-017/ui_pre/02_home.png`, `ui_pre/02_home.xml`.

---

## 3. Post-Foundation (`ae512a38`) Interactive Touch UI Results — **ALL 5 JOURNEYS PASS**

### A. Journeys 1, 2, 3, 4 (`node docs/evidence/P02-QA-MANUAL-017/run_post_interactive_auth_cart.cjs` — `exit 0`, `53s`)

| Journey | Real UI Action | Real HTTP Call | Observed UI / Server State | Result |
|---|---|---|---|---|
| **2. Home** | Cold boot (`pm clear` + `am start`) | `GET /wp-json/carmilla/v1/client-manifest`, `/api/products`, `/api/categories`, `/api/cart` | Real catalog (`کالای دیجیتال`, `پوشاک`, `جدیدترین محصولات`, `کارمیلا`) — **NO Safe Mode** | **PASS** |
| **3. Product Detail** | Tap product card (`999, 2399`) | `GET /api/products/carmilla-smartwatch-x1`, `/api/reviews/product/101`, `/api/questions/product/101` | `["ساعت هوشمند کارمیلا مدل X1","15 عدد موجود","انتخاب color","250٬000 تومان","200٬000 تومان","افزودن به سبد","خرید فوری"]` | **PASS** |
| **1. Auth & Session** | Tap `افزودن به سبد` → redirected to `ورود به کارمیلا` → typed `smoke@example.test` + `SmokePass123!` → tapped `ورود` | `POST /api/auth/login` → `GET /api/users/me` | Returned to Product Detail with active session established | **PASS** |
| **4A. Add to Cart** | Tap `افزودن به سبد` while authenticated | `POST /api/cart/items {"productId":null,"variantId":501,"qty":1}` → `GET /api/cart` | Button updated live to `"1" / "سبد خرید"`; server `cartState = { totalQty: 1, total: 200000 }` | **PASS** |
| **4B. Cart Qty & Total** | Open Cart screen → tap `+` (`120, 929`) | `PATCH /api/cart/items/501/adjust {"delta":1}` → `GET /api/cart` | Before: `200٬000 تومان` (qty `1`); After: **`400٬000 تومان` (qty `2`, discount `- 200٬000 تومان`)**; server `cartState = { totalQty: 2, total: 400000 }` | **PASS** |

### B. Journeys 5A, 5B, 5C (`node docs/evidence/P02-QA-MANUAL-017/run_full_5journey_comparison.cjs --label=post --apk=androidApp/build/outputs/apk/carmila/debug/androidApp-carmila-debug.apk` — `exit 0`, `43` HTTP requests)

| Scenario | Pre-Seeded Cart | Real HTTP Calls | Observed UI Texts | Post `GET /api/cart` | Result |
|---|---|---|---|---|---|
| **5A. Payment Success (`token=900`)** | `qty=2, total=400000` | `GET /api/orders/900` → **`DELETE /api/cart`** (1x) | `["موفقیت‌آمیز!","خرید شما در راه است.","بازگشت"]` | **`totalQty=0, items=[]`** | **PASS** |
| **5B. Payment Cancelled (`token=901`)** | `qty=2, total=400000` (independent) | `GET /api/orders/901` (NO `DELETE`) | `["اوپس!","پرداخت تایید نشد (وضعیت: cancelled)","بازگشت"]` | **`qty=2, total=400000`** | **PASS** |
| **5C. Invalid Token (`INVALID_BAD`)** | `qty=2, total=400000` (independent) | NO `GET /api/orders/*`, NO `DELETE` | Home outside Safe Mode; cart badge **`"2"`** visible | **`qty=2, total=400000`** | **PASS** |

---

## 4. Pre vs. Post Comparison Conclusion
- **PRE (`936674eb`)** crashed immediately on cold boot due to missing `Context` wiring in `TokenManager` / `SettingsFactory`.
- **POST (`ae512a38`)** resolves the crash cleanly and passes **all 5 interactive UI journeys** against a real stateful HTTP backend with zero Safe Mode fallback and authoritative server-side payment verification.
- Evidence directories: `docs/evidence/P02-QA-MANUAL-017/ui_pre/`, `ui_post/`, `ui_post_interactive/`.
- Status: **`DONE`** (`P02-T07` checked). Next remaining item in Phase 02: `P02-CORE-GATE-018` (real DB & artifact recovery drill).
