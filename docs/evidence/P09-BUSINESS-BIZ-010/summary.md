# P09-BUSINESS-BIZ-010 — Solo Internal Pilot Terms & Self-Checklist

- **Task ID:** `P09-BUSINESS-BIZ-010`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Status:** `DONE` *(waived external 3–5 partner agreement by explicit owner business decision; replaced with solo internal pilot checklist)*

## Owner Decision (`2026-12-20`)
- The project owner decided to execute pilot validation **internally as a solo operator** without sending external design-partner agreements to third-party stores.
- **No external partners are claimed or fabricated.**

## Solo Internal Pilot Checklist (Self-Use)
- [ ] **Scope:** Only enable verified modules for the pilot (`shop`, `blog`, `stories`, `banners`); keep unverified/unfinished modules disabled via `client-manifest`.
- [ ] **Zero Health Data / PII Rule (MANDATORY):** Never store real medical, clinical, or psychological test results, passwords, tokens, or real customer PII in logs, screenshots, Git, or beta feedback notes.
- [ ] **Feedback Log:** Maintain a simple weekly personal note of bugs, UX friction, and improvements (categorized by Severity: Sev0/Sev1/Sev2).
- [ ] **Payment Safety:** Verify all checkout tests use synthetic data or sandbox credentials only until real payment gate approval.
- [ ] **Exit / Go-Live Check:** Confirm `Sev0/1 = 0`, backup exists, and rollback steps in `docs/operations/PWA_DEPLOYMENT_RUNBOOK.md` are ready before opening to real users.
