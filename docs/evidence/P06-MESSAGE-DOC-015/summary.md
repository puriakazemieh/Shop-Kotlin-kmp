# Evidence for P06-MESSAGE-DOC-015

## Baseline
- Branch: `develop`
- HEAD commit: `78fef5b7` (clean working tree before edits)
- Dependency satisfied: `P06-QA-MANUAL-014` (`DONE`)

## Changes
- Updated `docs/operations/messaging.md` to align completely with verified Phase 06 controls (`P06-MESSAGE-ADR-001` through `P06-QA-MANUAL-014`):
  - Configuration: partial-tab save isolation, `show_in_rest = false`, `get_redacted_settings()`, external `CARMILLA_SECRET_KEY` / `SECURE_AUTH_KEY` encryption & double-encryption guard (`is_encrypted_payload()`).
  - SMS adapter: Generic HTTP (`CB_SMS_HTTP_Adapter`), `wp_safe_remote_request`, `redirection => 0`, `wp_json_encode`, configurable `sms_success_code` / `sms_message_id_field`.
  - Mail adapter: external SMTP compatibility, port (`1..65535`), `tls`/`ssl`, `is_email()` `From`, trim validation.
  - Template engine & OTP: allowlist, RTL, no `eval`, non-scalar guard, `CB_Auth_Controller::issue_otp()` `ProviderResult` validation.
  - Queue & retry: Action Scheduler dedupe and non-retryable permanent HTTP errors (`400/401/403/404/422`).
  - Key rotation: both API/SMTP credential rotation and `CARMILLA_SECRET_KEY` rotation + keyless behavior.
  - Troubleshooting: `debug.log` masking, HTTPS & `validate_outbound_url()` SSRF defense, response mapping, SMTP, non-retryable 4xx, missing secret key.
  - Data disclosure & privacy: explicit SMS/Email outbound payload boundaries, no extra PII/PHI, vendor-neutrality.
  - Rollback: non-destructive configuration rollback guidance.

## Verification
- Automated tests: N/A (documentation-only change within `docs/**`; no PHP/Kotlin source modified).
- Content review:
  - Vendor-neutral: PASS (zero hardcoded provider SDKs or vendor lock-in).
  - Data disclosure explicit: PASS (SMS = mobile + message text; Email = recipient + subject + body; no extra PII/PHI).
  - Security/Secret hygiene: PASS (no real secrets, tokens, or PII included).
  - Scope compliance: PASS (`docs/operations/messaging.md`, `docs/evidence/P06-MESSAGE-DOC-015/summary.md`, `docs/tasks/P06-MESSAGE-DOC-015.md`, `docs/tasks.md`, `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`).

## Rollback
- Revert the documentation commit (`git revert <commit>`) or restore `docs/operations/messaging.md` from `78fef5b7`.

## Reviewer
- Reviewer: AI Agent (verified against Phase 06 implementation and `P06-QA-AUTO-013` / `P06-QA-MANUAL-014` evidence)
- Result: PASS
