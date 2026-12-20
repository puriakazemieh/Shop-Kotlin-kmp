# Evidence for P06-SECURITY-SEC-008

- **Task ID:** `P06-SECURITY-SEC-008`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `38620e10` (`test(security): verify external secret key encryption, keyless guard, and masking (P06-SECURITY-CODE-007)`)
- **Final Status:** `DONE`

## Hardening Applied
Added `CB_SMS_HTTP_Adapter::validate_outbound_url(string $url): bool` in [class-cb-sms-http-adapter.php](../../../wordpress/carmilla-bridge/includes/class-cb-sms-http-adapter.php) invoked before `wp_safe_remote_request(..., ['redirection' => 0])`:
- Rejects non-`https://` schemes (`http://`, `file://`, etc.) and embedded userinfo (`user:pass@`).
- Rejects `localhost`, `*.local`, `metadata.google.internal`, and `metadata.goog`.
- Rejects private, loopback, link-local, and reserved IPv4/IPv6 literals via `FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE` (`127.0.0.1`, `::1`, `10/8`, `172.16/12`, `192.168/16`, `169.254.169.254`, `0.0.0.0`).
- Delegates final DNS/socket safety to WordPress `wp_safe_remote_request()` with `redirection => 0` so 302 redirects to internal/metadata targets are never followed.

## Executed Checks & Exit Codes
| Command | Result | Exit Code |
| --- | --- | --- |
| `docker exec test-env-wordpress-test-1 php -l .../class-cb-sms-http-adapter.php` | `No syntax errors detected` | `0` |
| `docker exec test-env-wordpress-test-1 php .../carmilla-bridge/tests/test-ssrf-defense-008.php` | **14 passed, 0 failed** | `0` |
| `docker exec test-env-wordpress-test-1 php .../carmilla-bridge/tests/test-sms-http-adapter-005.php` | **5 passed, 0 failed** | `0` |
| `./gradlew.bat :composeApp:compileKotlinJvm` | `BUILD SUCCESSFUL in 30s` (`234 actionable tasks: 30 executed, 204 up-to-date`) | `0` |

## Rollback Notes
- Revert this commit to restore prior `class-cb-sms-http-adapter.php` and remove `test-ssrf-defense-008.php`.
