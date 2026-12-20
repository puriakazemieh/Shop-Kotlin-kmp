# Evidence for P06-QA-MANUAL-014

- **Task ID:** `P06-QA-MANUAL-014`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `40debaa0` (`docs(messaging-qa): record full Phase 06 automated matrix pass (P06-QA-AUTO-013)`)
- **Environment:** Live Apache + WordPress + MariaDB Docker container (`test-env-wordpress-test-1`, `http://localhost:8080/wp-json/carmilla/v1/client-manifest` -> `HTTP 200`), synthetic accounts (`qa_integration_*`, deleted cleanly on shutdown), mail intercepted via `pre_wp_mail` (no external delivery or real PII).
- **Final Status:** `DONE`

## Real WordPress Admin Form QA Results (`smoke-integrations-form-real-wp.php`)

| Mode | Result | Verification |
| --- | --- | --- |
| `email` | `PASS integration_email mail=1 body=1 redirect=1 die=0 tab=0` | Exactly 1 synthetic test email dispatched with unslashed body & success redirect |
| `invalid` | `PASS integration_invalid mail=0 body=0 redirect=0 die=1 tab=0` | Unsupported message type (`fax`) rejected |
| `array` | `PASS integration_array mail=0 body=0 redirect=0 die=1 tab=0` | Array-typed POST parameter injection rejected |
| `tab` | `PASS integration_tab mail=0 body=0 redirect=0 die=0 tab=1` | Invalid array `?tab[]=` falls back safely to default SMS tab |
| `bad_nonce` | `PASS integration_bad_nonce mail=0 body=0 redirect=0 die=1 tab=0` | Invalid CSRF nonce blocked |
| `no_cap` | `PASS integration_no_cap mail=0 body=0 redirect=0 die=1 tab=0` | Non-admin (`subscriber`) blocked from executing `handle_test_message()` |

- **TOTAL_FAILED=0** across all 6 modes (exit `0`).

## Corroborated 3-Host, Redaction & Action Scheduler Evidence (from `P06-QA-AUTO-013` on `40debaa0`)
- `test-message-settings-data-002.php` (`8/8` pass across `plugin`, `co-install`, `theme`).
- `test-integrations-panel-003.php` (`15/15` pass — subscriber denied HTML render, zero plaintext/ciphertext secret leakage across all 5 tabs).
- `smoke-integration-log-redaction.php success/failure` (`PASS` — zero PII/body/secret in logs, `wp_die()`, or redirects).
- `test-message-queue-011.php` (`5/5` pass — Action Scheduler deduplication and non-retryable 4xx/config handling).

## Environment Note / Limitation
- Real external SMS/SMTP provider network delivery was intentionally intercepted (`pre_wp_mail` / `pre_http_request`) to avoid sending external messages or committing live credentials.

## Rollback Notes
- Documentation-only QA record; zero production code or DB schema changes.
