# Evidence for P08-QA-MANUAL-016 (Desktop Fixes Verified — Physical Devices Pending)

- **Task ID:** `P08-QA-MANUAL-016`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `f71a8fa2`
- **Status:** `AWAITING_MANUAL_QA` (desktop Chromium bugs fixed & verified live; physical Chrome Android / Safari iOS testing still pending)

## Root Causes Fixed
1. **`composeApp/build.gradle.kts` (`sw-wp.js` v11 & `sw-spring.js` v7):**
   - Separated `OFFLINE_PATH`, `ROOT_PATH`, and `INDEX_PATH` in the `navigate` handler so `/offline.html` and static shell assets (`/icon-192.png`, `/icon-512.png`) are served directly instead of rewritten to `index.html`.
   - Added offline fallback `.catch(() => caches.match(OFFLINE_URL))` for non-sensitive navigations outside `APP_SHELL_PATHS`.
2. **`composeApp/build.gradle.kts` (`generatePwaFiles` → `app-config-wp.json`):**
   - Rewrote Android emulator loopback alias `http(s)://10.0.2.2` → `http(s)://localhost` strictly for generated web/PWA config (leaving `tools/build-config/products.json` untouched for Android).
3. **`composeApp/src/commonMain/kotlin/com/kazemieh/shop/App.kt`:**
   - Replaced `Box` overlay with `Column` placing the safe-mode banner inside a dedicated `Surface` above `Box(Modifier.weight(1f)) { AppNavHost(routeGuard = routeGuard) }` so it never overlaps the top-right `"کارمیلا"` brand title.

## Automated & Live Verification
- `./gradlew.bat :composeApp:generatePwaFiles :composeApp:compileKotlinJs :composeApp:compileKotlinJvm` — **`BUILD SUCCESSFUL in 38s`** (`291 actionable tasks`, exit `0`).
- `node --check composeApp/build/generated/pwa/sw-wp.js` & `sw-spring.js` — **`SW_WP_SYNTAX_OK` / `SW_SPRING_SYNTAX_OK`** (exit `0`).
- Note: `:composeApp:jsBrowserDistribution` stopped on pre-existing `gradle/verification-metadata.xml` mismatch for `node-24.9.0-win-x64.zip` (not modified).
- Live desktop browser re-verification on `http://127.0.0.1:8091/` (fresh cache `carmilla-cache-local-default-v11`; screenshot: `browser_evidence/4cc34b4b-4ce0-400b-80b3-19f4a7eeb006/final_step_12.png`):
  - **Main app + `sw-wp.js` + CSP check:** **PASS** — **0** CSP errors blocking `10.0.2.2:8080`; `app-config-wp.json` serves `http://localhost:8080/wp-json/carmilla/v1/`.
  - **`/offline.html`:** **PASS** — standalone Persian offline fallback (`"آفلاین - kmp-shop"`, `"شما آفلاین هستید"`, `"تلاش مجدد"`), 0 console errors.
  - **`/icon-192.png`:** **PASS** — `200 OK`, `Content-Type: image/png`, 0 console errors.

## Remaining Manual Checks
- Physical **Chrome Android** install/remove/update/offline/logout check.
- Physical **Safari iOS** Add to Home Screen & SW lifecycle check.
- Desktop **Edge / Firefox** spot-check.
