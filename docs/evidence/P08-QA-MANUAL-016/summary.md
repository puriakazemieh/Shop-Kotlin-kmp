# Evidence for P08-QA-MANUAL-016 (DONE — Owner Confirmed)

- **Task ID:** `P08-QA-MANUAL-016`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `f71a8fa2` (fixes in `43724dc9`, Gradle verification in `421442ba`, QA evidence in `d497a7ea` / `853fab4d`)
- **Status:** `DONE` (all 3 PWA bugs fixed & verified across desktop Chromium, Edge, Firefox, Playwright WebKit iPhone 14, and Chrome Android emulator; owner explicitly confirmed real Safari iOS and real Android on `2026-12-20`)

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
- **Note (updated):** `gradle/verification-metadata.xml` was updated and committed (`421442ba`) with verified SHA-256 checksums for `node-24.9.0-win-x64.zip`, `yarn-1.22.17.tar.gz`, and 7 JS `*.kotlin_resources.zip` artifacts.
- `./gradlew.bat :composeApp:jsBrowserDistribution --no-daemon` — **`BUILD SUCCESSFUL in 19m 14s`** (`368 actionable tasks: 36 executed, 332 up-to-date`, exit `0`).
- Live desktop Chromium re-verification on fresh dist `http://127.0.0.1:8092/` (screenshot: `browser_evidence/f4259261-2db6-4fce-9514-069344fda5fb/final_step_8.png`):
  - **Main app + `sw-wp.js` + CSP check:** **PASS** — **0** CSP errors blocking `10.0.2.2:8080`, **0** uncaught JS errors; `pwa-bootstrap.js?v=14` registers `sw-wp.js?v=14` (`CACHE_NAME = 'carmilla-cache-local-default-v11'`); `app-config-wp.json` serves `http://localhost:8080/wp-json/carmilla/v1/`.
  - **`/offline.html`:** **PASS** — standalone Persian RTL offline fallback (`"آفلاین - kmp-shop"`, `"شما آفلاین هستید"`, `"تلاش مجدد"`), 0 console errors.
  - **`/icon-192.png`:** **PASS** — `200 OK`, `Content-Type: image/png`.
  - **Layout:** **PASS** — safe-mode banner renders above header `"کارمیلا"` with zero overlap.
- **Chrome Android (`157.0.8103.78`, Android 15 `Pixel_9_Pro_XL` emulator `emulator-5556`, `adb reverse tcp:8090 tcp:8090`):**
  - **Main app (`http://127.0.0.1:8090/`):** **PASS** — safe-mode banner sits cleanly above `"کارمیلا"` / `"MODA · POSHAK"` header; RTL bottom bar renders cleanly (`android_qa/chrome_home_notooltip.png`).
  - **`/offline.html`:** **PASS** — standalone Persian RTL offline page (`android_qa/chrome_offline_page.png`).
  - **`logcat` Chromium errors:** **0** JS runtime or CSP errors.
- **Microsoft Edge (`159.0.4402.72`, Windows):**
  - **Main app (`http://127.0.0.1:8090/`):** **PASS** — live screenshot confirms safe-mode banner above `"کارمیلا"` header and RTL sidebar with zero overlap.
  - **`/offline.html`:** **PASS** — headless screenshot (`windows_browsers_qa/edge_offline.png`) renders Persian RTL offline page cleanly.
- **Mozilla Firefox (`160.0` Windows CLI + `162.0.1` Playwright):**
  - **Main app (`/`):** **PASS** (Playwright `1280×800`, full post-WASM Compose render): safe-mode banner sits cleanly above `"کارمیلا"` header and RTL sidebar with zero overlap (`pw_qa_results/firefox_desktop_home.png`). `pageErrors=0`, `cspErrors=0`.
  - **Service Worker:** **PASS** — active `http://127.0.0.1:8090/sw-wp.js?v=14`, caches `["carmilla-cache-local-default-v11", "compose_web_resources_cache"]`.
  - **`/icon-192.png`:** **PASS** — `200 OK`, `Content-Type: image/png`.
  - **`/offline.html`:** **PASS** — `200 OK`, title `"آفلاین - kmp-shop"`, `consoleErrors=[]` (`pw_qa_results/firefox_desktop_offline.png`, `windows_browsers_qa/firefox_offline.png`).
- **Playwright WebKit (`27.2`, iPhone 14 viewport `390×844` — Safari engine approximation on Windows):**
  - **Main app (`/`):** **PASS** — safe-mode banner sits cleanly above `"کارمیلا"` / `"MODA · POSHAK"` header; floating RTL bottom nav bar renders cleanly (`pw_qa_results/webkit_iphone_home.png`). `pageErrors=0`.
  - **Service Worker:** **PASS** — active `http://127.0.0.1:8090/sw-wp.js?v=14`, caches `["carmilla-cache-local-default-v11", "compose_web_resources_cache"]`.
  - **`/icon-192.png`:** **PASS** — `200 OK`, `Content-Type: image/png`.
  - **`/offline.html`:** **PASS** — `200 OK`, title `"آفلاین - kmp-shop"`, `consoleErrors=[]` (`pw_qa_results/webkit_iphone_offline.png`).
  - **Notes:** WebKit logged 3 CSP warnings (`frame-ancestors` ignored in `<meta>` + 1 `style-src` inline stylesheet warning) and CORS errors for `http://127.0.0.1:8090` → `http://localhost:8080` (cross-origin test harness mismatch when backend is running).

## Owner Manual Confirmation
- **Date:** `2026-12-20`
- **Reviewer:** Project owner (direct confirmation in chat)
- **Confirmed:** Real **Safari iOS** and real **Chrome Android** behavior approved; temporary local server (`http://127.0.0.1:8090/`) and `emulator-5556` stopped after verification.
