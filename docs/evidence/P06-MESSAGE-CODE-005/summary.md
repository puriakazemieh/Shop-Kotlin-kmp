# Evidence for P06-MESSAGE-CODE-005

- **Task ID:** `P06-MESSAGE-CODE-005`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `f040ce21` (`test(messaging): verify wp_mail adapter and SMTP plugin compatibility (P06-MESSAGE-CODE-004)`)
- **Final Status:** `DONE`

## Hardening Applied
In [class-cb-sms-http-adapter.php](../../../wordpress/carmilla-bridge/includes/class-cb-sms-http-adapter.php):
- Enforced case-insensitive `https://` URL check and allowlisted HTTP methods (`POST`, `PUT`, `GET`, defaulting to `POST`).
- Hardened API key masking (`strlen($api_key) > 6 ? substr($api_key, 0, 4) . '***' : '***'`) so short keys are never exposed in full.
- Switched payload encoding to `wp_json_encode()` for WordPress UTF-8 consistency.
- Added configurable `sms_message_id_field` extraction (defaulting to `message_id`).

## Executed Checks & Exit Codes (Docker `test-env-wordpress-test-1`)
| Command | Result | Exit Code |
| --- | --- | --- |
| `php -l .../includes/class-cb-sms-http-adapter.php` | `No syntax errors detected` | `0` |
| `php .../carmilla-bridge/tests/test-sms-http-adapter-005.php` | **5 passed, 0 failed** | `0` |

## Rollback Notes
- Revert this commit to restore prior `class-cb-sms-http-adapter.php` and remove `test-sms-http-adapter-005.php`.
