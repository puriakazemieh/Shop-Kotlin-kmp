# Evidence for P06-MESSAGE-CODE-006

- **Task ID:** `P06-MESSAGE-CODE-006`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `2aec9317` (`fix(messaging): harden generic SMS HTTP adapter masking and message ID mapping (P06-MESSAGE-CODE-005)`)
- **Final Status:** `DONE`

## Hardening Applied
In [class-cb-mail-adapter.php](../../../wordpress/carmilla-bridge/includes/class-cb-mail-adapter.php):
- Enforced `smtp_port` range `1..65535` (falling back safely to `587`).
- Allowlisted `smtp_secure` strictly to `tls` or `ssl` (case-insensitive, defaulting to `tls`).
- Validated `email_from` with WordPress `is_email()` before assigning `$phpmailer->From`.
- Trimmed `smtp_host`, `smtp_user`, `email_from`, and `email_from_name`; preserved fail-safe early return when username is set without a decryptable password.

## Executed Checks & Exit Codes (Docker `test-env-wordpress-test-1`)
| Command | Result | Exit Code |
| --- | --- | --- |
| `php -l .../includes/class-cb-mail-adapter.php` | `No syntax errors detected` | `0` |
| `php .../carmilla-bridge/tests/test-mail-smtp-validation-006.php` | **4 passed, 0 failed** | `0` |
| `php .../carmilla-bridge/tests/test-mail-adapter-004.php` | **4 passed, 0 failed** | `0` |

## Rollback Notes
- Revert this commit to restore prior `class-cb-mail-adapter.php` and remove `test-mail-smtp-validation-006.php`.
