# Evidence for P02-CI-CODE-011

## Actions Completed (2026-12-21)
- Configured Gradle `dependencyLocking` (`lockAllConfigurations()`) in `build-logic/convention/src/main/kotlin/carmilla.kmp.library.gradle.kts` and `build-logic/convention/src/main/kotlin/carmilla.compose.application.gradle.kts`, persisting lockfiles inside `gradle/dependency-locks/`.
- Generated 30 lockfiles under `gradle/dependency-locks/` covering `:composeApp`, `:core:*`, and `:feature:*`.
- Retained `gradle/verification-metadata.xml`, `.github/.gitleaks.toml`, and `.github/.gitleaksignore`.
- Updated `.github/workflows/security.yml` to assert lockfile presence in CI before Gradle dependency verification.
- Extended `tools/security/verify_security_gates.cjs` with `Test 2b` (negative tampered lockfile check) and re-ran all 5 positive/negative tests successfully (`exit 0`).

## Detailed Verification Summary
See `docs/evidence/P02-CI-CODE-011/summary.md`.

## Status
DONE
