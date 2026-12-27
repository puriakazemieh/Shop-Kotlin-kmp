# Evidence for P02-CORE-CODE-005C

- **Status:** `DONE`
- **Reconciled on:** 2026-12-27
- **Verified artifacts in repository:**
  - `build-logic/convention/src/main/kotlin/carmilla.compose.application.gradle.kts` applied to `composeApp/build.gradle.kts` (replaces the earlier `carmilla.android.application` naming after the thin `androidApp` shell split in `P02-ARCH-CODE-013`).
  - `androidApp/build.gradle.kts` uses `com.android.application` directly as the thin Android shell and now also enforces `dependencyLocking` (`gradle/dependency-locks/androidApp.lockfile`).
