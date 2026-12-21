# Evidence for P10-PWA-BUILD-023 — Fresh Production JS/PWA Distribution Build & Smoke Check

- **Task ID:** `P10-PWA-BUILD-023`
- **Date:** `2026-12-21`
- **Branch:** `develop`
- **Baseline HEAD:** `f76f52af`
- **Status:** `DONE`

## Build Verification
- Command: `./gradlew.bat :composeApp:jsBrowserDistribution --no-daemon`
- Result: **`BUILD SUCCESSFUL in 27m 46s`** (`368 actionable tasks: 36 executed, 332 up-to-date`, exit `0`).
- Bundle includes `SideNavRail.kt` vertical scroll fix (`8a3e62ba`), `offline.html` `<main>` landmark (`8a3e62ba`), and `main.kt` payment-result query param scrubbing (`5082e120`).
- Non-blocking webpack warnings remain: `os`/`path` Node core polyfill notices and bundle size (`composeApp.js 10.5 MiB`, `skiko.wasm 8.24 MiB`).

## Live Smoke Check (`http://127.0.0.1:8097/`, Playwright Firefox `162.0.1`)
- `/` HTTP status: **`200 OK`**, `pageErrors: []`.
- Live payment query scrubbing: `/?status=success&paid=true&utm_source=smoke` → **`http://127.0.0.1:8097/?utm_source=smoke`** (forged fields stripped, unrelated param preserved).
- Active Service Worker: **`http://127.0.0.1:8097/sw-wp.js?v=14`** (`v11` cache).
- `app-config-wp.json` `apiRoot`: **`http://localhost:8080/wp-json/carmilla/v1/`**.
- `/icon-192.png`: **`200 OK`**, `Content-Type: image/png`.
- `/offline.html`: **`hasMain: true`**, `<h1>شما آفلاین هستید</h1>`, `dir="rtl"`, `lang="fa"`.
- Temporary HTTP server stopped cleanly after verification.
