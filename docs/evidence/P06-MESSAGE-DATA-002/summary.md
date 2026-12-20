# Evidence for P06-MESSAGE-DATA-002

- **Task ID:** `P06-MESSAGE-DATA-002`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `1bf83ef4` (`docs(messaging): harden ADR-008 contract and close P06-MESSAGE-ADR-001`)
- **Final Status:** `DONE`

## Real Bugs Found & Fixed
1. **Partial-tab save wipe (`MessageSettings::sanitize_settings`):** Previously initialized `$sanitized = []`, so saving the Email/SMTP tab wiped out SMS fields & encrypted `sms_api_key` (and vice versa). Fixed by merging onto existing `get_option(self::OPTION_NAME, [])`.
2. **WordPress `update_option()` -> `add_option()` double-encryption:** On first save when `carmilla_message_settings` does not exist in `wp_options`, WordPress core runs `sanitize_option()` twice in succession, double-encrypting `sms_api_key` / `smtp_pass` into unreadable ciphertext. Fixed with `is_encrypted_payload()` + unchanged `hash_equals` guard so secrets encrypt exactly once.
3. **HTTPS enforcement & redacted view:** Added strict `https://` validation on `sms_api_url` inside `sanitize_settings()` and added `MessageSettings::get_redacted_settings()` returning only configured booleans (`sms_api_key_configured`, `smtp_pass_configured`) with zero plaintext or ciphertext secret leakage.

## Executed Checks & Exit Codes (Docker `test-env-wordpress-test-1`)
| Command | Result | Exit Code |
| --- | --- | --- |
| `php -l .../inc/Settings/MessageSettings.php` | `No syntax errors detected` | `0` |
| `php .../tests/test-message-settings-data-002.php` | **8 passed, 0 failed** (incl. `plugin`, `co-install`, `theme` persistence) | `0` |
| `php .../tests/test-message-settings-encryption.php` | **11 passed, 0 failed** | `0` |
| `php .../tests/smoke-message-sender.php` | `Core MessageSender smoke tests PASSED.` | `0` |
| `node .gitnexus/run.cjs detect-changes --scope all --repo .` | `1 file, 2 symbols, Risk level: low` | `0` |

## Rollback Notes
- Revert this commit to restore prior `MessageSettings.php` behavior; zero database schema migrations added.
