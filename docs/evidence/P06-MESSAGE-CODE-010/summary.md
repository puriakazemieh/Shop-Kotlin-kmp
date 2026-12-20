# Evidence for P06-MESSAGE-CODE-010

- **Task ID:** `P06-MESSAGE-CODE-010`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `bc443f56` (`fix(messaging): guard non-scalar template values and verify allowlist/XSS/RTL (P06-MESSAGE-CODE-009)`)
- **Final Status:** `DONE`

## Hardening Applied
- Tightened `CB_Auth_Controller::issue_otp()` in [class-cb-auth-controller.php](../../../wordpress/carmilla-bridge/includes/class-cb-auth-controller.php) so `sent=true` is returned strictly when `CB_SMS_HTTP_Adapter::send()` returns an array with truthy `success` (`! is_wp_error( $result ) && is_array( $result ) && ! empty( $result['success'] )`).
- Verified that failed dispatches clear both `cb_otp_cooldown_*` and `cb_otp_*` transients, emit redacted generic logs (`Carmilla OTP dispatch unavailable (SMS adapter).` — zero phone, OTP code, or API key), and return HTTP `503 OTP_UNAVAILABLE`.
- Verified accepted dispatches return `200 { "sent": true }`, retain OTP/cooldown transients, and enforce `429 RATE_LIMIT` on immediate duplicate retries.
- Preserved anti-enumeration `200` behavior in `forgot_password()`.

## Executed Checks & Exit Codes (Docker `test-env-wordpress-test-1`)
| Command | Result | Exit Code |
| --- | --- | --- |
| `php -l .../includes/class-cb-auth-controller.php` | `No syntax errors detected` | `0` |
| `php .../carmilla-bridge/tests/test-otp-provider-result-010.php` | **4 passed, 0 failed** | `0` |

## Rollback Notes
- Revert this commit to restore the previous `issue_otp()` guard and remove `test-otp-provider-result-010.php`.
