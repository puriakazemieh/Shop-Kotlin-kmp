plugins {
    id("com.android.application")
    kotlin("android")
    id("org.jetbrains.kotlin.plugin.compose")
    id("org.jetbrains.compose")
}

kotlin {
    jvmToolchain(17)
}

android {
    namespace = "com.kazemieh.shop.app"
    compileSdk = 36

    defaultConfig {
        val customAppId = (project.findProperty("carmillaApplicationId") as String?)?.trim().orEmpty()
        applicationId = customAppId.ifEmpty { "com.kazemieh.shop" }
        minSdk = 24
        targetSdk = 36
        versionCode = 1
        versionName = "1.0"

        val brandProp = (project.findProperty("carmillaBrand") as String?)?.trim().orEmpty().ifEmpty { "carmila" }
        buildConfigField("String", "BRAND", "\"$brandProp\"")
        val backendProfileProp =
            (project.findProperty("backendProfile") as String?)
                ?.trim()
                ?.uppercase()
                ?.ifEmpty { null }
                ?: "WORDPRESS"
        if (backendProfileProp !in setOf("WORDPRESS", "SPRING")) {
            throw GradleException(
                "Unsupported backendProfile '$backendProfileProp'. Only WORDPRESS and SPRING are allowed.",
            )
        }
        buildConfigField("String", "BACKEND_PROFILE", "\"$backendProfileProp\"")
        val carmillaApiBase = (project.findProperty("carmillaApiBase") as String?)?.trim().orEmpty()
        buildConfigField("String", "API_BASE_OVERRIDE", "\"$carmillaApiBase\"")
    }
    buildFeatures {
        buildConfig = true
    }
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
    flavorDimensions += "backend"
    productFlavors {
        create("wordpress") {
            dimension = "backend"
            buildConfigField("String", "BACKEND_PROFILE", "\"WORDPRESS\"")
        }
        create("spring") {
            dimension = "backend"
            buildConfigField("String", "BACKEND_PROFILE", "\"SPRING\"")
        }
    }
    packaging {
        resources {
            excludes += "/META-INF/{AL2.0,LGPL2.1}"
        }
    }
    buildTypes {
        getByName("release") {
            isMinifyEnabled = false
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
}

dependencyLocking {
    lockAllConfigurations()
    lockFile.set(
        rootProject.layout.projectDirectory.file(
            "gradle/dependency-locks/androidApp.lockfile"
        )
    )
}
