plugins {
    id("carmilla.kmp.library")
    id("carmilla.skiko.browser-test")
    alias(libs.plugins.kotlinxSerialization)
}

// The PR gate invokes the root `test` task; KMP otherwise exposes only `jvmTest`.
tasks.register("test") {
    group = "verification"
    dependsOn("jvmTest")
}

kotlin {
    androidLibrary {
        namespace = "com.kazemieh.network"
    }

    sourceSets {
        commonMain {
            dependencies {
                implementation(libs.kotlinx.serialization)
                implementation(libs.koin.core)

                implementation(libs.ktor.client.core)
                implementation(libs.ktor.client.content.negotiation)
                implementation(libs.ktor.serialization.kotlinx.json)
                implementation(libs.ktor.client.logging)
                implementation(libs.ktor.client.auth)

                implementation(libs.kotlinx.coroutines.core)
                implementation(libs.kotlinx.coroutines.core)
                implementation(project(":core:common"))
                implementation(project(":core:config:capabilities"))
                implementation(libs.compose.components.resources)
            }
        }

        androidMain {
            dependencies {
                implementation(libs.ktor.client.android)
                implementation(libs.koin.android)
            }
        }

        iosMain {
            dependencies {
                implementation(libs.ktor.client.darwin)
            }
        }

        jsMain {
            dependencies {
                implementation(libs.ktor.client.js)
            }
        }

        jvmMain {
            dependencies {
                implementation(libs.ktor.client.cio)
            }
        }

        jvmTest {
            dependencies {
                implementation(kotlin("test"))
            }
        }
    }
}
