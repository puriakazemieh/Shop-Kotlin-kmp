# Evidence for P06-MESSAGE-CODE-011

- **Task ID:** `P06-MESSAGE-CODE-011`
- **Date:** `2026-12-20`
- **Baseline HEAD:** `05bba817` (`fix(messaging): require truthy ProviderResult before returning OTP sent=true (P06-MESSAGE-CODE-010)`)
- **Final Status:** `DONE`

## Hardening Applied
- Updated `CB_Message_Queue::process_sms()` in [class-cb-message-queue.php](../../../wordpress/carmilla-bridge/includes/class-cb-message-queue.php) to detect permanent HTTP client/auth errors (`400`, `401`, `403`, `404`, `422`) parsed from `WP_Error` messages alongside `invalid_config`/`missing_config`, logging only the sanitized code (`http_401`, `invalid_config`, etc.) and returning without throwing so Action Scheduler never retries permanent failures.
- Kept retryable errors (e.g., HTTP `503`) throwing cleanly so Action Scheduler retries.
- Verified real Action Scheduler deduplication (`as_has_scheduled_action`) for both SMS and Email queues.

## Executed Checks & Exit Codes (Docker `test-env-wordpress-test-1`)
| Command | Result | Exit Code |
| --- | --- | --- |
| `php -l .../includes/class-cb-message-queue.php` | `No syntax errors detected` | `0` |
| `php .../carmilla-bridge/tests/test-message-queue-011.php` | **5 passed, 0 failed** | `0` |

## Rollback Notes
- Revert this commit to restore prior `class-cb-message-queue.php` and remove `test-message-queue-011.php`.
