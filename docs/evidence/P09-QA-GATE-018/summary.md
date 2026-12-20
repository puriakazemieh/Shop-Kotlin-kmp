# Evidence for P09-QA-GATE-018 — Phase 09 Regression & Product Independence Gate

- **Task ID:** `P09-QA-GATE-018`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Current HEAD:** `4a8c949b`
- **Status:** `AWAITING_MANUAL_QA` (awaiting explicit owner GO/PASS sign-off on Phase 09 Exit Gate)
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

## Known Open Follow-Ups (Transparently Tracked)
1. **`DEF-017-01` (HIGH a11y follow-up):** Compose Web canvas semantics/focus tree & real auditory screen-reader check (NVDA/TalkBack/VoiceOver).
2. **Live sandbox payment gateway round-trip:** Needs active sandbox credentials (callback/refund/deliver test in `test-idempotency-lock-008.php` & end-to-end redirect).
3. **Fresh `:composeApp:jsBrowserDistribution` rebuild** after `SideNavRail.kt` scroll fix (`8a3e62ba`) before shipping a production RC tarball.
4. **Reverse proxy HTTP `frame-ancestors` CSP header** on staging/production.
5. **`O(N)` meta query optimization** for 10k+ enterprise migrations (`P07-MIGRATION-PERF-REVIEW-029`).
6. **Spring production backend:** Remains open until Gate P15.

## Owner Gate Decision Required
- **Approve (`PASS`)** `P09-QA-GATE-018` with the tracked open follow-ups above, closing Phase 09 (`23/23 DONE`) and unlocking `P10`?
- Or **Hold (`AWAITING_MANUAL_QA`)** until a specific item is resolved?
