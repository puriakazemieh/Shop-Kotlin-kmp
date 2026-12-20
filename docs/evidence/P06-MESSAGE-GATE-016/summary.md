# Evidence for P06-MESSAGE-GATE-016 (Phase 06 Messaging Exit Gate)

- **Task ID:** `P06-MESSAGE-GATE-016`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `11028242` (`docs(messaging): align operations guide with verified Phase 06 controls (P06-MESSAGE-DOC-015)`)
- **Gate Verdict:** **PASS (`DONE`)** — Phase 06 Shared Messaging (Theme + Plugin + Co-install)

## 1. Prerequisite Tasks Verified (15/15 `DONE`)
| Task ID | Commit | Evidence / Result |
| --- | --- | --- |
| `P06-MESSAGE-ADR-001` | `1bf83ef4` | `ADR-008-SHARED-MESSAGING.md` aligned with `ADR-006` & `MessageSender.php` |
| `P06-MESSAGE-DATA-002` | `445b2608` | `test-message-settings-data-002.php` (`8/8`, partial-tab save, double-encryption fix, `get_redacted_settings()`, 3-host persistence) |
| `P06-MESSAGE-CODE-003` | `bd5b9a20` | `test-integrations-panel-003.php` (`15/15`, 5 tabs, capability/redaction/health checks) |
| `P06-MESSAGE-CODE-004` | `f040ce21` | `test-mail-adapter-004.php` (`4/4`, external SMTP plugin compatibility) |
| `P06-MESSAGE-CODE-005` | `2aec9317` | `test-sms-http-adapter-005.php` (`5/5`, generic HTTP SMS, masking, configurable success/id field) |
| `P06-MESSAGE-CODE-006` | `d3e0e7e4` | `test-mail-smtp-validation-006.php` (`4/4`, port `1..65535`, `tls`/`ssl`, `is_email()` `From`, trim) |
| `P06-SECURITY-CODE-007` | `38620e10` | `smoke-message-secret-key.php` (`keyless`/`keyed` PASS) + `11/11` encryption tests |
| `P06-SECURITY-SEC-008` | `38b5e2df` | `test-ssrf-defense-008.php` (`14/14`, HTTPS-only, no userinfo, blocks private/loopback/metadata, `redirection => 0`) |
| `P06-MESSAGE-CODE-009` | `bc443f56` | `test-template-engine-009.php` (`5/5`, allowlist, RTL, no `eval`, non-scalar guard) |
| `P06-MESSAGE-CODE-010` | `05bba817` | `test-otp-provider-result-010.php` (`4/4`, `ProviderResult` required before `sent=true`) |
| `P06-MESSAGE-CODE-011` | `8916006e` | `test-message-queue-011.php` (`5/5`, Action Scheduler dedupe + non-retryable 4xx + retryable 503) |
| `P06-MESSAGE-CODE-012` | `53eacc34` | `smoke-integration-log-redaction.php` (`success`/`failure` PASS) |
| `P06-QA-AUTO-013` | `40debaa0` | All 15 WP Docker checks (`TOTAL_FAILED=0`) + `:composeApp:compileKotlinJvm` (`BUILD SUCCESSFUL in 23s`) |
| `P06-QA-MANUAL-014` | `78fef5b7` | Live Docker WP `smoke-integrations-form-real-wp.php` across 6 modes (`TOTAL_FAILED=0`, `client-manifest HTTP 200`) |
| `P06-MESSAGE-DOC-015` | `11028242` | `docs/operations/messaging.md` aligned (vendor-neutral, rotation, troubleshooting, data disclosure, rollback) |

## 2. Gate Evaluation Criteria
- **Generic SMS & `wp_mail` Quality:** PASS — verified vendor-neutral adapters (`CB_SMS_HTTP_Adapter`, `CB_Mail_Adapter`) with configurable response mapping and external SMTP plugin compatibility.
- **Credential Protection:** PASS — `MessageSettings` enforces external key (`CARMILLA_SECRET_KEY` / `SECURE_AUTH_KEY`), `show_in_rest = false`, `get_redacted_settings()`, double-encryption protection (`is_encrypted_payload()`), and log redaction.
- **SSRF Defense:** PASS — `validate_outbound_url()` enforces HTTPS-only, blocks userinfo/localhost/private/link-local/metadata endpoints, and sets `redirection => 0` (`14/14`).
- **Queue Deduplication & Retry:** PASS — Action Scheduler `CB_Message_Queue` deduplicates duplicate events and treats `400/401/403/404/422` as non-retryable (`5/5`).
- **3-Host Independence (`theme` / `plugin` / `co-install`):** PASS — shared messaging lives in `carmilla-core` and is wired cleanly by both independent host modes with zero cross-product dependency (`8/8` persistence tests).

## 3. SKU, Provider & External Cost Matrix
| SKU / Host Mode | Messaging Capability | External Cost / Requirement | Provider Restriction |
| --- | --- | --- | --- |
| `carmilla-theme` (standalone ZIP) | Shared `MessageSettings`, `wp_mail`/SMTP, Generic HTTP SMS, Templates, Action Scheduler Queue | Email: host/SMTP dependent (free or provider plan). SMS: paid credit with customer's chosen HTTP SMS provider. | Vendor-neutral; no hardcoded SDK or lock-in. Requires `CARMILLA_SECRET_KEY` (or `SECURE_AUTH_KEY`) for secret storage. |
| `carmilla-bridge` (standalone plugin ZIP) | Same Shared Core messaging contract & `Carmilla -> Integrations` admin panel | Same as above. | Vendor-neutral; HTTPS-only outbound SMS endpoints; external SMTP plugins supported. |
| `co-install` (Theme + Plugin) | Single canonical `MessageSettings` option & shared queue without conflict | Single set of customer provider credentials. | Same as above; no double-send or option wipe across tabs. |

## 4. Known Limitation
- Live external paid SMS/SMTP network calls were intentionally intercepted via `pre_http_request` / `pre_wp_mail` in the Docker sandbox to avoid committing real credentials or sending external messages. Production buyers configure their own provider credentials via `Carmilla -> Integrations` per `docs/operations/messaging.md`.

## 5. Rollback
- Gate closure modifies documentation only (`git revert <commit>` restores `AWAITING_MANUAL_QA` without touching runtime code or database state).

## 6. Reviewer & Final Decision
- Reviewer: AI Agent (acting under owner delegation for gate closure after full technical + Docker QA verification)
- Result: **PASS (`DONE`)**
