# Evidence for P09-QA-GATE-018 — Phase 09 Regression & Product Independence Gate

- **Task ID:** `P09-QA-GATE-018`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Current HEAD:** `4a8c949b`
- **Status:** `DONE` (`PASS` — explicitly approved by project owner on `2026-12-20`; 3 open follow-ups registered as official `P10` task cards `P10-PWA-A11Y-022`, `P10-PWA-BUILD-023`, `P10-PWA-SEC-024`; Phase 09 closed 23/23 `DONE`)
- **Owner / Authority:** `HUMAN` / `BOTH`

## Phase 09 Coverage (22/23 `DONE`)
- `P09-QA-DOC-001`, `P09-QA-AUTO-002`, `P09-QA-MANUAL-003`: **`DONE`**
- `P09-QA-MANUAL-004` (`24b7de7a`): **`DONE`** — live Docker WordPress QA (`http://localhost:8080/wp-json/carmilla/v1/`), guest cart `401`, forged payment status `404`, plus prior human `/login` reload PASS & IR postcode validation.
- `P09-QA-MANUAL-005` (`f97e6c77`): **`DONE`** — responsive `320×568` & `1920×1080` (`Sev0/1 = 0`), full browser matrix verified across Chromium/Edge/Firefox/WebKit iPhone 14/Chrome Android + owner real Safari/Android confirmation (`9bdede76`).
- `P09-QA-MANUAL-006` (`502a8fae`): **`DONE`** — SW `503` offline JSON, `/offline.html` `<main>` + `Tab`/`Enter`, `PaymentLockIdempotencyService` lock contention & lease release (`7/7` across `theme` / `plugin` / `co-install`), opaque session resilience.
- `P09-QA-MANUAL-006B` (`bdcf115d`): **`DONE`** — live `client-manifest` (`200 OK`, `co-install`, 24h TTL) + `FeatureRouteGuardTest` (`BUILD SUCCESSFUL in 32s`).
- `P09-SECURITY-SEC-007` through `P09-TELEMETRY-QA-022`: **`DONE`**
- `P09-BUSINESS-BIZ-010` (`dbec799f`), `P09-BUSINESS-OPS-011` (`1dd1a433`), `P09-BUSINESS-BIZ-012`, `P09-QA-MANUAL-013` (`d0308a16`), `P09-OBSERVABILITY-BIZ-014` (`5f120f9b`), `P09-QA-MANUAL-015` (`3e330497`), `P09-BUSINESS-BIZ-016` (`4a8c949b`), `P09-QA-OPS-017`: **`DONE`** (external cohorts/financials waived by explicit owner solo-operator policy; reusable checklists recorded with zero fabricated data).

## Prerequisite Phase Gates
- **Phase 06 (Shared Messaging):** **`DONE / PASS`** (`83352088`)
- **Phase 07 (Seed & Customer Migration):** **`DONE / PASS`** (`7d07aa3b`, `f71a8fa2`)
- **Phase 08 (Web/PWA):** **25/25 `DONE`**, `P08-PWA-GATE-019` **`PASS`** (`d5ce5806`), `P08-PWA-SEC-020` **`DONE`** (`5082e120`)

## Fresh Gate Checks — 2026-12-20
- **3 WordPress Host Modes (`Carmilla_Kernel` on `test-env-wordpress-test-1`):**
  - `theme`: `ACTIVE=51`, `BY_THEME=1`, `BY_PLUGIN=0` — **PASS**
  - `plugin`: `ACTIVE=51`, `BY_THEME=0`, `BY_PLUGIN=1` — **PASS**
  - `co-install`: `ACTIVE=51`, `BY_THEME=1`, `BY_PLUGIN=1` — **PASS**
- **Baseline JVM + JS Compilation:** `./gradlew.bat :composeApp:compileKotlinJvm :composeApp:compileKotlinJs --no-daemon` — **`BUILD SUCCESSFUL in 23s`** (`290 actionable tasks: 30 executed, 260 up-to-date`, exit `0`).

## Known Open Follow-Ups (Tracked as Official Queue Cards)
1. **`DEF-017-01` (Compose Web canvas semantics & real screen-reader):** Registered as **`P10-PWA-A11Y-022`**.
2. **Fresh `:composeApp:jsBrowserDistribution` rebuild before shipping RC:** Registered as **`P10-PWA-BUILD-023`**.
3. **Reverse proxy HTTP `frame-ancestors` CSP header:** Registered as **`P10-PWA-SEC-024`**.
4. **Live sandbox payment gateway round-trip:** Already tracked in Phase 05 (`P05-PAYMENT-MANUAL-015` / `P05-PAYMENT-GATE-025..027`).
5. **`O(N)` meta query optimization** for 10k+ enterprise migrations (`P07-MIGRATION-PERF-REVIEW-029`).
6. **Spring production backend:** Remains open until Gate **P15**.

## Gate Outcome (`2026-12-20`)
- Owner explicitly approved Option 1: create official `P10` follow-up cards for the 3 untracked items and close **`P09-QA-GATE-018`** as **`PASS (DONE)`**.

## Phase 02 Permitted Architecture Exceptions Disposition (`2026-12-27`)
Reconciled from `docs/evidence/P02-CORE-GATE-018/report.md` (`P02-T09`):
- The 4 pre-existing `feature -> feature` dependencies remain explicitly allowlisted in `architecture-check.gradle.kts` (which now runs automatically on `check`, `lint`, `test`, `assembleDebug`, and in `pr-gate.yml`, blocking any new violation):
  1. `:feature:academy -> :feature:details` (`ProductReviewsSection`, `VideoPlayer`) — Target refactor phase: **P13**
  2. `:feature:clinic -> :feature:details` (`ProductReviewsSection`) — Target refactor phase: **P14**
  3. `:feature:main -> :feature:cart` (`CartScreen`) — Target refactor phase: **P04/UI shell follow-up**
  4. `:feature:main -> :feature:catalog` (`ProductsOverviewScreen`, `SearchScreen`) — Target refactor phase: **P04/UI shell follow-up**
- **Disposition:** Explicitly tracked as deferred architectural debt (zero new violations permitted); not silently dropped. Does not block Phase 02 Foundation `PASS`.
