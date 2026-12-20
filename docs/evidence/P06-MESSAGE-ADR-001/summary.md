# Evidence for P06-MESSAGE-ADR-001

- **Task ID:** `P06-MESSAGE-ADR-001`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `c563c8bf` (`docs(payment-gate): record PASS for P05-PAYMENT-GATE-024 core and ZarinPal gate`)
- **Final Status:** `DONE`

## Verification Summary
- Audited and upgraded [ADR-008-SHARED-MESSAGING.md](../../architecture/adr/ADR-008-SHARED-MESSAGING.md) against `INDEPENDENT_PRODUCTS_SPEC_FA.md`, `ADR-006`, and existing `wordpress/packages/carmilla-core/inc/Messaging/MessageSender.php`:
  - Documents exact 3-host singular-kernel contract (`theme`, `plugin`, `co-install` via `Carmilla_Kernel`).
  - Documents normalized provider result, HTTPS/SSRF (`redirection => 0`), no-`eval` template boundary, idempotent queue/retry contract, and redacted audit/PII/secret boundaries.
  - Clearly distinguishes existing core baseline (`MessageSender`, `MessageSettings`) from follow-up Phase 06 implementation cards (`002`–`015`).

## Baseline Messaging Checks (Docker `test-env-wordpress-test-1`)
| Command | Result | Exit Code |
| --- | --- | --- |
| `php .../tests/smoke-message-sender.php` | `Core MessageSender smoke tests PASSED.` | `0` |
| `php .../tests/test-message-settings-encryption.php` | `Summary: 11 passed, 0 failed.` | `0` |
| `php .../tests/smoke-message-secret-key.php` | Exited `2` (out of scope for ADR-only task; tracked under `P06-SECURITY-CODE-007`) | `2` |

## Security Check
- Zero secrets, API keys, SMTP passwords, or recipient PII included in ADR or evidence.
- Documentation-only change; rollback is reverting this commit.
