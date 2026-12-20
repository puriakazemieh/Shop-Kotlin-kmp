# P09-QA-MANUAL-013 — Solo Internal UAT Checklist & Payment-Integrity Summary

- **Task ID:** `P09-QA-MANUAL-013`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Status:** `DONE` *(external 3–5 partner UAT cohort waived by owner solo-operator policy established in `P09-BUSINESS-BIZ-010` / `dbec799f`; no external sign-offs fabricated)*

## Evidence Referenced (Zero Payment Mismatch on Verified Paths)
- `P08-PWA-SEC-020` (`5082e120`): `PaymentSecurityAuditTest` + `HostedRedirectOpaqueSessionTest` (`BUILD SUCCESSFUL in 2m 2s`) — forged `status=success&amount=1&cart=clear&paid=true` ignored, unpaid/expired sessions do NOT clear cart, only authoritative `VERIFIED / paid=true` clears cart once, and web URL history is scrubbed.
- `P09-QA-MANUAL-004` (`24b7de7a`): Live Docker WordPress QA (`http://localhost:8080/wp-json/carmilla/v1/`) — catalog/product `200 OK`, guest cart `401 Unauthorized`, forged payment status `404 Not Found`.
- `P09-QA-MANUAL-005` (`f97e6c77`): Responsive `320×568` & `1920×1080` (`Sev0/1 = 0`).
- `P09-QA-MANUAL-006` (`502a8fae`): Lock contention & lease release PASS across `theme` / `plugin` / `co-install` (`7/7`).
- `P09-QA-MANUAL-006B` (`bdcf115d`): Live `client-manifest` `200 OK` + `FeatureRouteGuardTest` PASS.

## Solo Internal UAT Self-Checklist (Before Live Traffic)
- [ ] Run one full sandbox order flow with synthetic data and confirm WooCommerce total === displayed app total (`payment mismatch = 0`).
- [ ] Cancel one sandbox payment and verify cart stays intact.
- [ ] Confirm zero real customer PII or health data appears in logs or screenshots.

## Known Limitation
- No external 3–5 partner sign-off was collected because the owner operates this pilot solo.
