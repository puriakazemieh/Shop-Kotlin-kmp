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
    lockFile.set(
        rootProject.layout.projectDirectory.file(
            "gradle/dependency-locks/${project.path.trim(':').replace(':', '-')}.lockfile"
        )
    )
}

