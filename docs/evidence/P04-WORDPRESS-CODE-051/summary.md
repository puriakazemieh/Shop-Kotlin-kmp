# Evidence: P04-WORDPRESS-CODE-051

- **Date:** 2026-11-29T16:02:16+03:30
- **Task:** `P04-WORDPRESS-CODE-051` — قرارداد canonical WordPress برای کلاینت Kotlin
- **Scope:** Wire alignment between WordPress `/wp-json/carmilla/v1/client-manifest` (`RestInfrastructure`) and Kotlin `RemoteFeatureManifestClient` / `WordPressHostMode`, plus Kotlin JVM tests (`WordPressCanonicalContractTest.kt`), KMP JS/JVM compilation, and real WordPress 3-mode verification (`test-wp-kotlin-contract-051.php`, `test-rest-boundary-009.php`).

## Changed Files
- `core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/ConfigurationModels.kt`
- `core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/RemoteFeatureManifestClient.kt`
- `core/config/capabilities/src/jvmTest/kotlin/com/kazemieh/config/capabilities/WordPressCanonicalContractTest.kt`
- `wordpress/packages/carmilla-core/tests/test-wp-kotlin-contract-051.php`
- `docs/tasks/P04-WORDPRESS-CODE-051.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `./gradlew.bat :core:config:capabilities:jvmTest :composeApp:compileKotlinJs :composeApp:compileKotlinJvm` -> exit `0` (`WordPressCanonicalContractTest` verified all 3 wire modes `theme`/`plugin`/`co-install` and enum forms, `providerMetadata` decoding under `strictJson`, `401`/`403` failures, tenant/hostMode/backend mismatches, `feature-off` sync, trusted origin enforcement, and `PrivateSessionNamespace` cache isolation).
2. `php .../test-wp-kotlin-contract-051.php` inside `test-env-wordpress-test-1` -> `P04-WORDPRESS-CODE-051: 20 passed, 0 failed.` (exit `0`) across `plugin`, `theme`, and `co-install` modes including ETag `304`, `feature-off` manifest sync, and `401`/`403` negative check.
3. `php .../test-rest-boundary-009.php` inside `test-env-wordpress-test-1` -> `Results: Total: 74 | Passed: 74 | Failed: 0` (exit `0`).
4. `php .../verify-all-phase04-real-wp.php` inside `test-env-wordpress-test-1` -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).
5. `git diff --check` -> exit `0`.

## Scope Boundaries / Limitations
- Spring backend is untouched (post-P15 gate).
- Next queued task: `P04-CI-CODE-043`.
