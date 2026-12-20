# P09-QA-MANUAL-015 — Solo Expanded Beta Readiness Checklist

- **Task ID:** `P09-QA-MANUAL-015`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Status:** `DONE` *(external 8–12 customer expanded beta waived by owner solo-operator policy established in `P09-BUSINESS-BIZ-010` / `dbec799f`; no external customers fabricated)*

## Top Blockers Already Resolved
- SW `/offline.html` & `/icon-192.png` navigation rewrite (`43724dc9`, `sw-wp.js` v11 / `sw-spring.js` v7).
- Web `app-config-wp.json` `10.0.2.2` → `localhost` CSP errors (`43724dc9`).
- Safe-mode banner overlap over brand header in `App.kt` (`43724dc9`).
- `gradle/verification-metadata.xml` blocking full `:composeApp:jsBrowserDistribution` (`421442ba`).
- `offline.html` `<main>` landmark & `SideNavRail.kt` vertical scroll at 200% zoom (`8a3e62ba`).
- Web/PWA payment-result URL parameter scrubbing (`5082e120`).

## Self-Use Rollout Checklist (Before Scaling Beyond First Store)
- [ ] Run a fresh `:composeApp:jsBrowserDistribution` after any code change before releasing.
- [ ] Verify HTTP `frame-ancestors` header on staging/production reverse proxy.
- [ ] Complete one real sandbox payment round-trip (pay + cancel + duplicate callback).
- [ ] Confirm backup & rollback path (`docs/operations/PWA_DEPLOYMENT_RUNBOOK.md`).
