plugins {
    id("org.jetbrains.kotlin.multiplatform")
    id("com.android.kotlin.multiplatform.library")
    id("com.android.lint")
}

kotlin {
    jvmToolchain(17)
    androidLibrary {
        compileSdk = 36
        minSdk = 24
        androidResources.enable = true
    }

    iosX64()
    iosArm64()
    iosSimulatorArm64()

    js {
        browser()
    }

    jvm()

    sourceSets {
        commonTest {
            dependencies {
                implementation(kotlin("test"))
            }
        }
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

