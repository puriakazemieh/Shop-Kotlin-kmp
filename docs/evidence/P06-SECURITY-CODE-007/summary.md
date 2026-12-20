# Evidence for P06-SECURITY-CODE-007

- **Task ID:** `P06-SECURITY-CODE-007`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `d3e0e7e4` (`fix(messaging): validate SMTP TLS mode, port range, and From email (P06-MESSAGE-CODE-006)`)
- **Final Status:** `DONE`

## Verification Summary & Fix
- Fixed include-path resolution in [smoke-message-secret-key.php](../../../wordpress/packages/carmilla-core/tests/smoke-message-secret-key.php) so it runs identically in both repo layout and mounted plugin layout inside WordPress Docker.
- Verified `MessageSettings` secret lifecycle:
  - Encryption key comes strictly from `CARMILLA_SECRET_KEY` / `SECURE_AUTH_KEY` outside DB (zero hardcoded or DB-stored encryption key).
  - Keyless mode refuses to encrypt with any fallback, preserves prior ciphertext, emits `add_settings_error`, and blocks SMS/SMTP outbound overrides.
  - Keyed mode encrypts/decrypts/rotates cleanly, rejects tampered/garbage hex, supports legacy decoding, and avoids `base64_encode`/`base64_decode`.
  - `show_in_rest = false` and `MessageSettings::get_redacted_settings()` prevent REST/admin/export exposure of plaintext or ciphertext secrets.

## Executed Checks & Exit Codes (Docker `test-env-wordpress-test-1`)
| Command | Result | Exit Code |
| --- | --- | --- |
| `php .../smoke-message-secret-key.php keyless` | `PASS: keyless secret handling` | `0` |
| `php .../smoke-message-secret-key.php keyed` | `PASS: keyed secret handling` | `0` |
| `php .../test-message-settings-encryption.php` | **11 passed, 0 failed** | `0` |
| `php .../test-message-settings-data-002.php` | **8 passed, 0 failed** | `0` |
| `php .../carmilla-bridge/tests/test-integrations-panel-003.php` | **15 passed, 0 failed** | `0` |

## Rollback Notes
- Test-path fix and documentation only; zero production code or DB schema changes.
