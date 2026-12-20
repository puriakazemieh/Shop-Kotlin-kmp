# Evidence for P08-QA-MANUAL-017 — A11y / Keyboard / Screen Reader / RTL / Zoom 200%

- **Task ID:** `P08-QA-MANUAL-017`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `9bdede76`
- **Environment:** Playwright Firefox `162.0.1` against fresh `composeApp/build/dist/js/productionExecutable/` served at `http://127.0.0.1:8093/` (stopped after test)
- **Status:** `AWAITING_MANUAL_QA` (automated golden pages & defect list captured; real screen-reader UX with NVDA/TalkBack/VoiceOver and defect triage remain for owner/human QA)

## Golden Pages Verified
1. **Home (`/` — `1280×800`, 100%):**
   - `lang="fa"`, `dir="rtl"`, `title="kmp-shop"`, `scrollWidth=1280 / clientWidth=1280` (no horizontal overflow).
   - Safe-mode banner sits cleanly above `"کارمیلا"` / `"MODA · POSHAK"` header and RTL navigation rail (`خانه`, `جستجو`, `سبد خرید`, `پروفایل`).
   - Artifact: `a11y_017/home_100.png`
2. **Home (`/` — `640×400`, zoom 200% equivalent):**
   - `scrollWidth=640 / clientWidth=640` (no horizontal overflow); header and safe-mode banner reflow cleanly.
   - Artifact: `a11y_017/home_zoom200_viewport.png`
3. **Offline (`/offline.html` — `1280×800`, 100%):**
   - `lang="fa"`, `dir="rtl"`, `title="آفلاین - kmp-shop"`, `<h1>شما آفلاین هستید</h1>`, no horizontal overflow (`1280/1280`).
   - Keyboard `Tab` focuses `<a href="/">تلاش مجدد</a>` with visible focus ring (`outline: auto 1px`).
   - Artifact: `a11y_017/offline_100.png`
4. **Offline (`/offline.html` — `640×400`, `font-size: 200%`):**
   - `scrollWidth=640 / clientWidth=640` (no horizontal overflow); heading and body text scale cleanly and remain legible.
   - Artifact: `a11y_017/offline_zoom200.png`

## Defect List
| ID | Severity | Area | Finding | Status / Fix |
| --- | --- | --- | --- | --- |
| `DEF-017-01` | **HIGH** | Keyboard / Screen Reader (`/`) | Compose Web root exposes `semanticOrInteractiveDomNodes=1`, `bodyTextLen=0`; pressing `Tab` 4× keeps `document.activeElement` on `BODY` (`tabTrail: [BODY, BODY, BODY, BODY]`). | **OPEN (follow-up):** Requires Compose Multiplatform Web semantics/focus bridge or dedicated upgrade + real NVDA/VoiceOver/TalkBack verification. |
| `DEF-017-02` | **LOW** | Landmarks (`/offline.html`) | `offline.html` lacked a `<main>` landmark (`hasMainLandmark: false`). | **FIXED:** Wrapped offline card in `<main class="container">` in `composeApp/src/webMain/resources/offline.html`. |
| `DEF-017-03` | **MEDIUM** | Zoom 200% / Short Viewport (`/`) | At `640×400`, the 4th RTL navigation rail item (`پروفایل`) clipped below the bottom fold without scroll. | **FIXED:** Added `.verticalScroll(rememberScrollState())` in `feature/main/src/commonMain/kotlin/com/kazemieh/main/component/SideNavRail.kt`; JS + JVM compilation **`BUILD SUCCESSFUL in 49s`**. |

## Verification of Fixes
- `./gradlew.bat :feature:main:compileKotlinJs :feature:main:compileKotlinJvm :composeApp:compileKotlinJs :composeApp:compileKotlinJvm --no-daemon` — **`BUILD SUCCESSFUL in 49s`** (`290 actionable tasks: 35 executed, 255 up-to-date`, exit `0`).
- `composeApp/src/webMain/resources/offline.html` confirmed `<main class="container">...</main>`.

## Remaining Manual Checks (for Human / Screen Reader QA)
- Test `/` and `/offline.html` with a real screen reader (**NVDA** on Windows Firefox/Edge, **TalkBack** on Chrome Android, or **VoiceOver** on Safari iOS) to verify announcement order and label clarity (`DEF-017-01`).
- Confirm whether `DEF-017-01` should be tracked as a follow-up task outside `P08-PWA-GATE-019`.
