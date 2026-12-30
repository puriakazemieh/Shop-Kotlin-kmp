import java.security.MessageDigest

plugins {
    id("com.android.application")
    kotlin("android")
    id("org.jetbrains.kotlin.plugin.compose")
    id("org.jetbrains.compose")
}

kotlin {
    jvmToolchain(17)
}

// Build-time identity is independent of the backend selected for this APK.
data class AndroidBuildIdentity(
    val brand: String,
    val label: String,
    val primary: String,
    val applicationId: String,
    val versionCode: Int,
    val versionName: String,
)

val identityFile = rootProject.layout.projectDirectory.file("build-logic/android-identities.json")
val identityMap = groovy.json.JsonSlurper().parseText(providers.fileContents(identityFile).asText.get()) as Map<*, *>
val identities = identityMap.map { (brand, raw) ->
    val row = raw as Map<*, *>
    AndroidBuildIdentity(
        brand as String, row["label"] as String, row["primary"] as String,
        row["applicationId"] as String, row["versionCode"] as Int, row["versionName"] as String
    )
}
require(identities.distinctBy { it.applicationId }.size == identities.size) { "Android application ID collision" }
require(identities.distinctBy { it.label }.size == identities.size) { "Android label collision" }
require(identities.distinctBy { it.primary }.size == identities.size) { "Android launcher color collision" }
identities.forEach {
    require(it.primary.matches(Regex("#[0-9A-F]{6}")) && it.label.isNotBlank())
    require(it.versionCode in 1..2100000000 && it.versionName.isNotBlank())
}

// Bind the signed manifest to the exact operator inputs without embedding the config or a key.
val productsFile = rootProject.layout.projectDirectory.file("tools/build-config/products.json")
val productsHash = MessageDigest.getInstance("SHA-256")
    .digest(providers.fileContents(productsFile).asBytes.get())
    .joinToString("") { "%02x".format(it) }
val templateRevision = providers.gradleProperty("androidTemplateRevision").orElse("local").get()
require(templateRevision == "local" || templateRevision.matches(Regex("[0-9a-f]{40}")))

android {
    namespace = "com.kazemieh.shop.app"
    compileSdk = 36

    defaultConfig {
        minSdk = 24
        targetSdk = 36
        if (providers.gradleProperty("sessionProbe").orNull == "true") {
            testInstrumentationRunner = "com.kazemieh.shop.SessionProbe"
        }

        buildConfigField("String", "BRAND", "\"carmila\"")
        val backendProfileProp =
            (project.findProperty("backendProfile") as String?)
                ?.trim()
                ?.uppercase()
                .orEmpty()
        if (backendProfileProp.isNotEmpty() && backendProfileProp !in setOf("WORDPRESS", "SPRING")) {
            throw GradleException(
                "Unsupported backendProfile '$backendProfileProp'. Only WORDPRESS and SPRING are allowed.",
            )
        }
        buildConfigField("String", "BACKEND_PROFILE", "\"$backendProfileProp\"")
        val carmillaApiBase = (project.findProperty("carmillaApiBase") as String?)?.trim().orEmpty()
        val channel = providers.gradleProperty("androidDistribution").orElse("direct").get()
        val overrideKind = if (carmillaApiBase.isEmpty()) "spec" else "override"
        manifestPlaceholders["buildReceipt"] = listOf(
            "v1", templateRevision, productsHash, backendProfileProp.ifEmpty { "default" }, channel, overrideKind
        ).joinToString(":")
        buildConfigField("String", "API_BASE_OVERRIDE", "\"$carmillaApiBase\"")
    }
    buildFeatures {
        buildConfig = true
    }
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
    flavorDimensions += "brand"
    productFlavors {
        identities.forEach { identity ->
            create(identity.brand) {
                dimension = "brand"
                applicationId = identity.applicationId
                versionCode = identity.versionCode
                versionName = identity.versionName
                buildConfigField("String", "BRAND", "\"$name\"")
                val returnHost = providers.gradleProperty("paymentReturnHost.${identity.brand}")
                    .orNull.orEmpty().trim().lowercase()
                require(returnHost.isEmpty() || (
                    returnHost.length <= 253 && '.' in returnHost &&
                        returnHost.substringAfterLast('.').any { it in 'a'..'z' } &&
                        returnHost.split('.').all { it.matches(Regex("[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?")) }
                )) { "Expected a DNS hostname for ${identity.brand} payment return" }
                buildConfigField("String", "PAYMENT_RETURN_HOST", "\"$returnHost\"")
                manifestPlaceholders["paymentHost"] = returnHost.ifEmpty { "disabled.invalid" }
                manifestPlaceholders["paymentEnabled"] = returnHost.isNotEmpty().toString()
                resValue("string", "app_name", identity.label)
                resValue("color", "brand_primary", identity.primary)
            }
        }
    }
    packaging {
        resources {
            excludes += "/META-INF/{AL2.0,LGPL2.1}"
        }
    }
    buildTypes {
        getByName("release") {
            // Opt in for QA until the toolchain supports Kotlin 2.3 metadata.
            val optimize = providers.gradleProperty("androidOptimizeRelease")
                .map { it.toBooleanStrict() }.orElse(false).get()
            isMinifyEnabled = optimize
            isShrinkResources = optimize
            proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")
        }
    }
}

dependencies {
    implementation(project(":composeApp"))
    implementation(project(":core:common"))
    implementation(project(":core:designSystem"))
    implementation(libs.androidx.activity.compose)
    implementation(libs.koin.android)
    debugImplementation(libs.compose.uiTooling)
    testImplementation(libs.junit)
    androidTestImplementation(project(":core:data"))
    androidTestImplementation(project(":core:domain"))
    androidTestImplementation(project(":core:network"))
    androidTestImplementation(project(":core:config:capabilities"))
    androidTestImplementation(libs.multiplatform.settings)
    androidTestImplementation(libs.kotlinx.coroutines.core)
}
