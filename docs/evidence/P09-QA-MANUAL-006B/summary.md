# Evidence for P09-QA-MANUAL-006B — Runtime Feature Toggle & Deep-Link Gating

- **Task ID:** `P09-QA-MANUAL-006B`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `502a8fae`
- **Status:** `DONE` (live manifest contract + automated deep-link gating verified; full real-device process restart with live admin panel toggle noted as environment limitation)

## Live Verification — 2026-12-20
1. **Live `client-manifest` endpoint (`http://localhost:8080/wp-json/carmilla/v1/client-manifest`):**
   - HTTP **`200 OK`**, `schemaVersion: 1`, `manifestVersion: "2026.08.1"`, `backendProfile: "WORDPRESS"`, `hostMode: "co-install"`, `tenantId: "local-default"`.
   - TTL window verified: `issuedAt: "2026-12-20T14:17:28+00:00"`, `expiresAt: "2026-12-21T14:17:28+00:00"` (24h).
   - Feature map served dynamically without client rebuild: `commerce.core=true`, `content.blog=true`, `stories=true`, `banners=true`, `shop=true`; `academy.core=false`, `clinic.booking=false`, `psych.tests=false`, `builder.core=false`.
2. **Deep-link gating (`FeatureRouteGuardTest`):**
   - Command: `./gradlew.bat :core:navigation:jvmTest --tests "com.kazemieh.navigation.FeatureRouteGuardTest" --no-daemon`
   - Result: **`BUILD SUCCESSFUL in 32s`** (`226 actionable tasks: 29 executed, 197 up-to-date`, exit `0`).
   - Verified disabled-feature deep links are blocked safely to `FeatureUnavailable` while enabled-feature deep links pass.
3. **Prior WordPress QA checks:** Safe-mode banner handling when remote manifest is unreachable was verified live on desktop Chromium, Edge, Firefox, WebKit iPhone 14, and Chrome Android (`P08-QA-MANUAL-016` / `P08-QA-MANUAL-017`).

## Notes / Limitations
- Replaced legacy mojibake text in this summary with clean UTF-8.
- Physical-device `Process restart` with a live wp-admin UI toggle on a staging environment was not executed in this headless pass.
