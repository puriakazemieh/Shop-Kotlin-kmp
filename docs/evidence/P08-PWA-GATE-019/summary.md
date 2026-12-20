# Evidence for P08-PWA-GATE-019 — Phase 08 Web/PWA Release Candidate Gate

- **Task ID:** `P08-PWA-GATE-019`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Current HEAD:** `5a1e54aa`
- **Status:** `DONE` (`PASS` — explicitly approved by project owner on `2026-12-20`; Spring production remains open until Gate P15; `P08-PWA-SEC-020` unlocked as `READY`)
- **Owner / Authority:** `HUMAN`

## Prerequisite Coverage (Phase 08)
- `P08-PWA-ADR-001` through `P08-QA-AUTO-015F`: **20/20 `DONE`**
- `P08-QA-MANUAL-016` (Cross-browser + Android/iOS): **`DONE`** (`9bdede76`)
  - 3 PWA bugs fixed in `43724dc9`: SW offline/icon navigation (`sw-wp.js` v11 / `sw-spring.js` v7), web `app-config-wp.json` `10.0.2.2` → `localhost`, and safe-mode banner layout overlap in `App.kt`.
  - Full `:composeApp:jsBrowserDistribution` verified after `gradle/verification-metadata.xml` update (`421442ba`, **`BUILD SUCCESSFUL in 19m 14s`**).
  - Verified on Desktop Chromium (`http://127.0.0.1:8092/`), Edge (`159.0.4402.72`), Firefox (`160.0` CLI + `162.0.1` Playwright post-WASM), Playwright WebKit (`27.2`, iPhone 14 `390×844`), and Chrome Android (`157.0.8103.78`, Android 15 `Pixel_9_Pro_XL` emulator); real Safari iOS & real Android confirmed by owner on `2026-12-20`.
- `P08-QA-MANUAL-017` (A11y / Keyboard / Screen Reader / RTL / Zoom 200%): **`DONE`** (`5a1e54aa`)
  - `DEF-017-02` (`<main>` landmark in `offline.html`) & `DEF-017-03` (`.verticalScroll(rememberScrollState())` in `SideNavRail.kt`) fixed in `8a3e62ba` (`BUILD SUCCESSFUL in 49s`) and `offline.html` `<main>` + `Tab`/`Enter` verified live.
  - **`DEF-017-01` (OPEN follow-up):** Compose Web canvas exposes `semanticOrInteractiveDomNodes=1` and leaves `Tab` on `BODY`; real auditory screen-reader check (**NVDA / TalkBack / VoiceOver**) not executed in headless environment.
- `P08-PWA-OPS-018` (`docs/operations/PWA_DEPLOYMENT_RUNBOOK.md`): **`DONE`**

## Release Candidate Artifact
- **Artifact:** `composeApp/build/dist/js/productionExecutable/`
  - `composeApp.js` (`10.5 MiB`), `skiko.wasm` (`8.24 MiB`), `sw-wp.js` (`CACHE_NAME = carmilla-cache-local-default-v11`), `sw-spring.js` (`v7`), `app-config-wp.json` (`apiRoot: http://localhost:8080/wp-json/carmilla/v1/`), `offline.html` (with `<main>` landmark).
  - Runbook: `docs/operations/PWA_DEPLOYMENT_RUNBOOK.md`
  - **Note on build freshness:** After `8a3e62ba` (`SideNavRail.kt` scroll fix), `:feature:main:compileKotlinJs` & `:composeApp:compileKotlinJs` succeeded (`49s`) and `offline.html` was synced into `dist/`, but a fresh 19-min `jsBrowserDistribution` rebuild should be run before shipping a production RC tarball.

## Backend Scope Statement
- **Spring production backend:** Explicitly remains **OPEN until Gate P15** (per card contract).
- **WordPress modes:** Theme-only, Plugin-only, and co-install are the required supported modes; owner sign-off is required to confirm RC scope before closing this gate.

## Known Non-Blocking / Open Items
1. **`DEF-017-01`** (HIGH a11y follow-up): Compose Web canvas semantics & real screen-reader verification.
2. **Benign `<meta>` CSP warning:** `frame-ancestors` ignored in `<meta>` tag (must be sent as HTTP header in staging/production).
3. **WebKit strict `style-src` warning** and cross-origin test-harness CORS mismatch (`127.0.0.1:8090` → `localhost:8080`).
4. **Bundle size webpack warnings:** `composeApp.js` (`10.5 MiB`) and `skiko.wasm` (`8.24 MiB`), plus Node core polyfill warnings for `os`/`path`.
5. **Next Phase 08 task after Gate PASS:** `P08-PWA-SEC-020` (payment-result URL query must be treated only as an opaque trigger verified against authoritative server query).

## Owner Gate Decision Required
- **Approve (`PASS`)** `P08-PWA-GATE-019` with the known open items above (keeping Spring production open until P15), unlocking `P08-PWA-SEC-020`?
- Or **Hold (`AWAITING_MANUAL_QA`)** until specific items (e.g., fresh `jsBrowserDistribution` rebuild or `DEF-017-01`) are addressed?
