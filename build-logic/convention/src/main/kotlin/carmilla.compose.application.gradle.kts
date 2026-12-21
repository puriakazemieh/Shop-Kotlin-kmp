plugins {
    id("org.jetbrains.kotlin.multiplatform")
    id("com.android.kotlin.multiplatform.library")
    id("org.jetbrains.kotlin.plugin.compose")
    id("org.jetbrains.compose")
    id("org.jetbrains.compose.hot-reload")
}

kotlin {
    jvmToolchain(17)
    androidLibrary {
        compileSdk = 36
        minSdk = 24
    }

    iosX64 {
        binaries.framework {
            baseName = "ComposeApp"
            isStatic = true
        }
    }
    iosArm64 {
        binaries.framework {
            baseName = "ComposeApp"
            isStatic = true
        }
    }
    iosSimulatorArm64 {
        binaries.framework {
            baseName = "ComposeApp"
            isStatic = true
        }
    }

    jvm()

    js {
        browser()
        binaries.executable()
    }
}

dependencyLocking {
    lockAllConfigurations()
    ignoredDependencies.addAll(
        "org.jetbrains.compose.desktop:desktop-jvm-windows-x64",
        "org.jetbrains.compose.desktop:desktop-jvm-linux-x64",
        "org.jetbrains.compose.desktop:desktop-jvm-macos-x64",
        "org.jetbrains.compose.desktop:desktop-jvm-macos-arm64",
        "org.jetbrains.skiko:skiko-awt-runtime-windows-x64",
        "org.jetbrains.skiko:skiko-awt-runtime-linux-x64",
        "org.jetbrains.skiko:skiko-awt-runtime-macos-x64",
        "org.jetbrains.skiko:skiko-awt-runtime-macos-arm64",
    )
    lockFile.set(
        rootProject.layout.projectDirectory.file(
            "gradle/dependency-locks/${project.path.trim(':').replace(':', '-')}.lockfile"
        )
    )
}


