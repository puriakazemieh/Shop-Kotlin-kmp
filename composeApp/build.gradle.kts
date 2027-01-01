import groovy.json.JsonSlurper
import com.android.build.api.dsl.androidLibrary
import org.jetbrains.compose.desktop.application.dsl.TargetFormat
import org.jetbrains.kotlin.gradle.dsl.JvmTarget

plugins {
    id("carmilla.compose.application")
}

val desktopSku = providers.gradleProperty("desktopSku").map { sku ->
    require(sku.matches(Regex("[a-z][a-z0-9-]*"))) { "Invalid desktopSku: '$sku'" }
    sku
}
val desktopPackageName = desktopSku.map { sku ->
    val products = JsonSlurper().parse(rootProject.file("tools/build-config/products.json")) as Map<*, *>
    val identities = JsonSlurper().parse(rootProject.file("build-logic/android-identities.json")) as Map<*, *>
    require(products.containsKey(sku)) { "Unknown desktopSku: '$sku'" }
    val identity = identities[sku] as? Map<*, *>
    requireNotNull(identity?.get("applicationId") as? String) { "Missing package identity for desktopSku '$sku'" }
}

val generateDesktopPackageConfig by tasks.registering {
    val selectedSku = desktopSku.orElse("")
    val tenantId = providers.gradleProperty("desktopTenantId").map { id ->
        require(id.matches(Regex("[A-Za-z0-9][A-Za-z0-9._-]*"))) { "Invalid desktopTenantId" }
        require(desktopSku.isPresent) { "desktopTenantId requires desktopSku" }
        id
    }.orElse("")
    val outputDir = layout.buildDirectory.dir("generated/source/desktopPackageConfig/jvmMain/kotlin")
    inputs.property("desktopSku", selectedSku)
    inputs.property("desktopTenantId", tenantId)
    outputs.dir(outputDir)

    doLast {
        val file = outputDir.get().file("com/kazemieh/shop/DesktopPackageConfig.kt").asFile
        file.parentFile.mkdirs()
        val skuLiteral = selectedSku.get().takeIf { it.isNotEmpty() }?.let { "\"$it\"" } ?: "null"
        val tenantLiteral = tenantId.get().takeIf { it.isNotEmpty() }?.let { "\"$it\"" } ?: "null"
        file.writeText(
            """
            package com.kazemieh.shop

            internal object DesktopPackageConfig {
                val sku: String? = $skuLiteral
                val tenantId: String? = $tenantLiteral
            }
            """.trimIndent() + "\n"
        )
    }
}

val generateProductSpecs by tasks.registering {
    val inputFile = rootProject.file("tools/build-config/products.json")
    val outputDir = layout.buildDirectory.dir("generated/source/buildConfig/commonMain/kotlin")
    val distribution = providers.gradleProperty("androidDistribution").orElse("direct")
    inputs.property("androidDistribution", distribution)
    val identitiesFile = rootProject.file("build-logic/android-identities.json")
    inputs.file(identitiesFile)
    inputs.file(inputFile)
    outputs.dir(outputDir)

    doLast {
        val outDir = outputDir.get().asFile
        val outFile = File(outDir, "com/kazemieh/shop/GeneratedProductSpecs.kt")
        outFile.parentFile.mkdirs()
        
        val identities = JsonSlurper().parseText(identitiesFile.readText()) as Map<*, *>
        val jsonText = inputFile.readText()
        val parsedJson = JsonSlurper().parseText(jsonText) as Map<*, *>

        // Zero-secret validation: ensure no credentials or secret keys exist in build config
        val forbiddenKeywords = listOf("password", "secret", "private_key", "token", "apikey")
        fun assertNoSecrets(element: Any?, path: String) {
            when (element) {
                is Map<*, *> -> {
                    for ((k, v) in element) {
                        val keyLower = k.toString().lowercase()
                        require(forbiddenKeywords.none { keyLower.contains(it) }) {
                            "Potential secret key detected in $path: $k"
                        }
                        assertNoSecrets(v, "$path.$k")
                    }
                }
                is List<*> -> {
                    element.forEachIndexed { i, itm -> assertNoSecrets(itm, "$path[$i]") }
                }
                is String -> {
                    val valLower = element.lowercase()
                    require(forbiddenKeywords.none { valLower.contains("$it=") || valLower.contains("$it:") }) {
                        "Potential secret pattern detected in $path: $element"
                    }
                }
            }
        }
        assertNoSecrets(parsedJson, "products.json")

        // Deterministic sorting of SKUs
        val sortedEntries = parsedJson.entries.sortedBy { it.key.toString() }
        
        val sb = StringBuilder()
        sb.appendLine("package com.kazemieh.shop")
        sb.appendLine()
        sb.appendLine("import com.kazemieh.config.capabilities.*")
        sb.appendLine("import kotlin.collections.setOf")
        sb.appendLine("import kotlin.collections.mapOf")
        sb.appendLine()
        require(distribution.get() in setOf("direct", "play")) { "androidDistribution must be direct or play" }
        sb.appendLine("object GeneratedProductSpecs {")
        sb.appendLine("    const val isPlayDistribution = ${distribution.get() == "play"}")
        sb.appendLine("    val specs = mapOf<String, ProductBuildSpec>(")
        
        for ((skuObj, specObj) in sortedEntries) {
            val sku = skuObj as String
            val spec = specObj as Map<*, *>
            require(sku.isNotBlank() && !sku.contains(' ')) { "Invalid SKU: '$sku' in products.json" }
            val identity = requireNotNull(identities[sku] as? Map<*, *>) { "Missing build identity for $sku" }
            val appId = identity["applicationId"] as String
            val version = identity["versionName"] as String
            val code = identity["versionCode"] as Int
            require(appId.matches(Regex("[A-Za-z][A-Za-z0-9_]*(?:[.][A-Za-z][A-Za-z0-9_]*)+")))
            require(version.matches(Regex("[A-Za-z0-9._-]+")) && code in 1..2100000000)
            val tenant = spec["tenant"] as Map<*, *>
            val branding = spec["branding"] as Map<*, *>
            val backend = spec["backendProfile"] as Map<*, *>
            val features = spec["compiledFeatureIds"] as List<*>
            val featuresString = features.joinToString(", ") { "\"$it\"" }
            val authHosts = (backend["allowedAuthHosts"] as List<*>).joinToString(", ") { "\"$it\"" }
            
            sb.appendLine("        \"${sku}\" to ProductBuildSpec(")
            sb.appendLine("            productKind = ProductKind.${spec["productKind"]},")
            sb.appendLine("            sku = \"${spec["sku"]}\",")
            sb.appendLine("            platform = ClientPlatform.${spec["platform"]},")
            sb.appendLine("            tenant = TenantConfig(\"${tenant["id"]}\"),")
            sb.appendLine("            branding = BrandingConfig(\"${branding["id"]}\", \"${branding["displayName"]}\", \"${branding["currency"]}\"),")
            sb.appendLine("            buildIdentity = BuildIdentity(\"$appId\", \"$version\", $code),")
            sb.appendLine("            backendProfile = BackendProfile(BackendKind.${backend["kind"]}, \"${backend["apiRoot"]}\", \"${backend["assetRoot"]}\", setOf(${authHosts}), ${backend["contractVersion"]}, \"${backend["manifestPath"]}\"),")
            sb.appendLine("            compiledFeatureIds = setOf(${featuresString})")
            sb.appendLine("        ),")
        }
        sb.appendLine("    )")
        sb.appendLine()
        sb.appendLine("    val localConfigs = mapOf<String, LocalFeatureManifestConfig>(")
        for ((skuObj, specObj) in sortedEntries) {
            val sku = skuObj as String
            val spec = specObj as Map<*, *>
            val backend = spec["backendProfile"] as Map<*, *>
            val tenant = spec["tenant"] as Map<*, *>
            val local = spec["localFeatures"] as Map<*, *>
            sb.appendLine("        \"${sku}\" to LocalFeatureManifestConfig(")
            sb.appendLine("            backendKind = BackendKind.${backend["kind"]},")
            sb.appendLine("            tenantId = \"${tenant["id"]}\",")
            sb.appendLine("            contentBlog = ${local["contentBlog"]},")
            sb.appendLine("            commerceCore = ${local["commerceCore"]},")
            sb.appendLine("            commercePhysical = ${local["commercePhysical"]},")
            sb.appendLine("            commerceDigital = ${local["commerceDigital"]}")
            sb.appendLine("        ),")
        }
        sb.appendLine("    )")
        sb.appendLine("}")
        outFile.writeText(sb.toString())
    }
}

kotlin {
    androidLibrary {
        namespace = "com.kazemieh.shop"
    }
    sourceSets {
        androidMain.dependencies {
            implementation(libs.androidx.activity.compose)
            implementation(libs.koin.android)
        }
        commonMain { kotlin.srcDir(generateProductSpecs.map { it.outputs.files.singleFile }) }
        commonMain.dependencies {
            implementation(libs.compose.runtime)
            implementation(libs.compose.foundation)
            implementation(libs.compose.material3)
            implementation(libs.compose.ui)
            implementation(libs.compose.components.resources)
            implementation(libs.androidx.lifecycle.runtimeCompose)
            implementation(projects.core.designSystem)
            implementation(project(":core:config:capabilities"))

            implementation(project(":core:common"))
            implementation(project(":core:domain"))

            implementation(libs.kotlinx.serialization)
            implementation(libs.ktor.client.core)
            implementation(libs.multiplatform.settings)
            implementation(libs.koin.core)
            implementation(libs.koin.compose)

            implementation(project(":feature:auth"))
            implementation(project(":feature:profile"))
            implementation(project(":feature:orders"))
            implementation(project(":feature:main"))
            implementation(project(":feature:cart"))
            implementation(project(":feature:catalog"))
            implementation(project(":feature:settings"))
            implementation(project(":feature:details"))
            implementation(project(":feature:admin:products"))
            implementation(project(":feature:admin:orders"))
            implementation(project(":feature:admin:options"))
            implementation(project(":feature:admin:wallet"))
            implementation(project(":feature:admin:blog"))
            implementation(project(":feature:admin:academy"))
            implementation(project(":feature:admin:clinic"))
            implementation(project(":feature:blog"))
            implementation(project(":feature:support"))
            implementation(project(":feature:academy"))
            implementation(project(":feature:clinic"))
            implementation(project(":feature:psychtest"))
            implementation(project(":feature:admin:psychtest"))
            implementation(project(":feature:comparison"))

            implementation(project(":core:network"))
            implementation(project(":core:data"))
            implementation(project(":core:designSystem"))
            implementation(project(":core:navigation"))


        }

        jvmMain { kotlin.srcDir(generateDesktopPackageConfig.map { it.outputs.files.singleFile }) }
        jvmMain.dependencies {
            implementation(compose.desktop.currentOs)
            implementation(libs.kotlinx.coroutinesSwing)
        }

        jvmTest.dependencies {
            implementation(kotlin("test"))
            implementation("org.jetbrains.compose.ui:ui-test:${libs.versions.composeMultiplatform.get()}")
            implementation(libs.koin.compose.viewmodel)
        }

        jsMain {
            dependencies {
            }
        }
    }
}


dependencies {
}

compose.desktop {
    application {
        mainClass = "com.kazemieh.shop.MainKt"

        nativeDistributions {
            targetFormats(TargetFormat.Dmg, TargetFormat.Msi, TargetFormat.Deb)
            val appId = desktopPackageName.getOrElse("com.kazemieh.shop")
            packageName = appId
            packageVersion = "1.0.0"
            macOS { bundleID = appId }
        }
    }
}


val generatePwaFiles by tasks.registering {
    val inputFile = rootProject.file("tools/build-config/products.json")
    val outputDir = layout.buildDirectory.dir("generated/pwa")
    inputs.file(inputFile)
    outputs.dir(outputDir)

    doLast {
        val outDir = outputDir.get().asFile
        outDir.mkdirs()
        
        val jsonText = inputFile.readText()
        val parsedJson = groovy.json.JsonSlurper().parseText(jsonText) as Map<*, *>
        
        // A provisioned worker has only its own product. Development keeps both profiles.
        val sole = parsedJson.values.singleOrNull() as? Map<*, *>
        val profile = (sole?.get("backendProfile") as? Map<*, *>)?.get("kind")
        require(sole == null || profile in setOf("SPRING", "WORDPRESS"))
        val key = parsedJson.keys.singleOrNull() as? String
        if (sole != null) {
            require(key != null && key.matches(Regex("[a-z][a-z0-9]{0,31}")))
            val unused = if (profile == "SPRING") "wp" else "spring"
            listOf("app-config-$unused.json", "manifest-$unused.json", "sw-$unused.js").forEach {
                val stale = File(outDir, it)
                check(!stale.exists() || stale.delete())
            }
        }
        if (profile != "SPRING") {
            val carmilaSpec = sole ?: parsedJson["carmila"] as Map<*, *>
            val wpBackend = carmilaSpec["backendProfile"] as Map<*, *>
            val wpTenant = carmilaSpec["tenant"] as Map<*, *>
            val wpTenantId = wpTenant["id"] as String
            val rawWpApiRoot = (wpBackend["apiRoot"] as String).trimEnd('/')
            // Rewrite Android emulator loopback alias to localhost for web/PWA builds so it matches browser CSP.
            val webWpApiRoot = rawWpApiRoot
                .replace("http://10.0.2.2", "http://localhost")
                .replace("https://10.0.2.2", "https://localhost")
            val wpApiRoot = "$webWpApiRoot/wp-json/carmilla/v1/"
            val wpManifest = File(outDir, "manifest-wp.json")
            wpManifest.writeText("""{
  "id": "com.kazemieh.shop.wp",
  "name": "Carmilla WordPress App",
  "short_name": "CarmillaWP",
  "start_url": "./",
  "scope": "./",
  "display": "standalone",
  "background_color": "#ffffff",
  "theme_color": "#000000",
  "icons": [
    {
      "src": "./icon-192.png",
      "sizes": "192x192",
      "type": "image/png"
    },
    {
      "src": "./icon-512.png",
      "sizes": "512x512",
      "type": "image/png"
    }
  ]
}""")

            val wpConfig = File(outDir, "app-config-wp.json")
            wpConfig.writeText("""{
  "sku": "${key ?: "carmila"}",
  "tenantId": "$wpTenantId",
  "backend": {
    "kind": "WORDPRESS",
    "apiRoot": "$wpApiRoot",
    "allowedAuthHosts": ${groovy.json.JsonOutput.toJson(if (sole == null) listOf("localhost", "127.0.0.1") else wpBackend["allowedAuthHosts"])}
  },
  "features": ${groovy.json.JsonOutput.toJson(carmilaSpec["compiledFeatureIds"])}
}""")

            val wpSw = File(outDir, "sw-wp.js")
            wpSw.writeText("""
const CACHE_PREFIX = 'carmilla-cache-wp:' + encodeURIComponent('${wpTenantId}') + ':' + encodeURIComponent(self.registration.scope) + ':';
const CACHE_NAME = CACHE_PREFIX + 'v13';
const SENSITIVE_PATHS = ['/auth', '/account', '/profile', '/address', '/favorite', '/support', '/order', '/payment', '/message', '/health', '/clinic', '/psych', '/wp-json/cb/v1/auth'];
const APP_SHELL_URLS = ['./', './index.html', './composeApp.js', './styles.css', './icon-192.png', './icon-512.png', './offline.html']
  .map(path => new URL(path, self.registration.scope).toString());
const APP_SHELL_PATHS = new Set(APP_SHELL_URLS.map(url => new URL(url).pathname));
const INDEX_URL = new URL('./index.html', self.registration.scope).toString();
const OFFLINE_URL = new URL('./offline.html', self.registration.scope).toString();
const OFFLINE_PATH = new URL(OFFLINE_URL).pathname;
const ROOT_PATH = new URL('./', self.registration.scope).pathname;
const INDEX_PATH = new URL(INDEX_URL).pathname;
const PUBLIC_CONTENT_PATHS = ['/catalog', '/content', '/wp-json/cb/v1/catalog', '/wp-json/cb/v1/content'];

function isSensitiveRequest(request, url) {
  const path = url.pathname.toLowerCase();
  return SENSITIVE_PATHS.some(prefix => path.includes(prefix))
    || request.headers.has('authorization')
    || url.searchParams.has('token')
    || url.searchParams.has('access_token');
}

function isCacheablePublicRequest(request, url) {
  if (request.method !== 'GET' || url.origin !== self.location.origin || isSensitiveRequest(request, url)) return false;
  return APP_SHELL_PATHS.has(url.pathname)
    || PUBLIC_CONTENT_PATHS.some(prefix => url.pathname === prefix || url.pathname.startsWith(prefix + '/'));
}

function offlineResponse() {
  return new Response(JSON.stringify({ error: 'offline', message: 'عملیات در حالت آفلاین امکان‌پذیر نیست.' }), {
    headers: { 'Content-Type': 'application/json' }, status: 503
  });
}

self.addEventListener('message', function(event) {
  if (event.data && event.data.type === 'CARMILLA_LOGOUT') {
    // Retain only the exact, preinstalled public files for offline recovery.
    event.waitUntil(caches.open(CACHE_NAME).then(async cache => {
      const entries = await cache.keys();
      await Promise.all(entries.filter(req => !APP_SHELL_URLS.includes(req.url)).map(req => cache.delete(req)));
    }));
    return;
  }
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      return cache.addAll(APP_SHELL_URLS).then(function() {
        if (!self.registration.active) return self.skipWaiting();
      });
    })
  );
});

self.addEventListener('fetch', function(event) {
  const requestUrl = new URL(event.request.url);
  const isSensitive = isSensitiveRequest(event.request, requestUrl);
  
  if (isSensitive || event.request.method !== 'GET') {
    event.respondWith(fetch(event.request).catch(offlineResponse));
    return;
  }

  if (!isCacheablePublicRequest(event.request, requestUrl)) {
    if (event.request.mode === 'navigate' && !isSensitive && requestUrl.origin === self.location.origin) {
      event.respondWith(
        fetch(event.request).catch(function() {
          return caches.match(OFFLINE_URL, { cacheName: CACHE_NAME });
        })
      );
      return;
    }
    event.respondWith(fetch(event.request));
    return;
  }

  if (event.request.mode === 'navigate') {
    if (requestUrl.pathname === OFFLINE_PATH) {
      event.respondWith(
        caches.match(OFFLINE_URL, { cacheName: CACHE_NAME }).then(function(response) {
          return response || fetch(event.request);
        })
      );
      return;
    }
    if (requestUrl.pathname === ROOT_PATH || requestUrl.pathname === INDEX_PATH) {
      event.respondWith(
        // Cached HTML alone cannot start Compose without the live bootstrap and configuration.
        fetch(event.request).catch(function() {
          return caches.match(OFFLINE_URL, { cacheName: CACHE_NAME });
        })
      );
      return;
    }
    // Serve static shell assets (e.g. icons) directly instead of rewriting to index.html.
    event.respondWith(
      caches.match(event.request, { cacheName: CACHE_NAME }).then(function(response) {
        return response || fetch(event.request);
      }).catch(function() {
        return caches.match(OFFLINE_URL, { cacheName: CACHE_NAME });
      })
    );
    return;
  }

  event.respondWith(
    caches.match(event.request, { cacheName: CACHE_NAME }).then(function(response) {
      if (response) {
        return response;
      }
      return fetch(event.request).then(function(networkResponse) {
        if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic'
            && !networkResponse.redirected && !/private|no-store/i.test(networkResponse.headers.get('Cache-Control') || '')) {
          const responseToCache = networkResponse.clone();
          return caches.open(CACHE_NAME)
            .then(cache => cache.put(event.request, responseToCache))
            .then(() => networkResponse, () => networkResponse);
        }
        return networkResponse;
      });
    })
  );
});

function notificationTarget(value) {
  const home = self.registration.scope;
  const contact = new URL('#/contact', home).href;
  return value === '#/contact' || value === contact ? contact : home;
}

self.addEventListener('push', function(event) {
  let target;
  try {
    target = event.data?.json()?.url;
  } catch (error) {
    // Invalid payloads use the same generic notice.
  }
  event.waitUntil(self.registration.showNotification('پیام جدید', {
    body: 'شما یک پیام جدید دارید',
    icon: new URL('./icon-192.png', self.registration.scope).href,
    data: { url: notificationTarget(target) }
  }));
});

self.addEventListener('notificationclick', function(event) {
  event.notification.close();
  event.waitUntil(clients.openWindow(notificationTarget(event.notification.data?.url)));
});

self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(cacheNames) {
      return Promise.all(
        cacheNames.map(function(cacheName) {
          if (cacheName.startsWith(CACHE_PREFIX) && cacheName !== CACHE_NAME) {
            return caches.delete(cacheName);
          }
        })
      ).then(function() {
        return self.clients.claim();
      });
    })
  );
});
""")

        }
        if (profile != "WORDPRESS") {
            // Use a compiled Spring SKU. Atris is a WordPress product.
            val springSpec = sole ?: parsedJson["academy"] as Map<*, *>
            check((springSpec["backendProfile"] as Map<*, *>)["kind"] == "SPRING")
            val springBackend = springSpec["backendProfile"] as Map<*, *>
            val springFeatures = groovy.json.JsonOutput.toJson(springSpec["compiledFeatureIds"])
            val springTenant = springSpec["tenant"] as Map<*, *>
            val springTenantId = springTenant["id"] as String
            val springManifest = File(outDir, "manifest-spring.json")
            springManifest.writeText("""{
  "id": "com.kazemieh.shop.spring",
  "name": "Carmilla Spring App",
  "short_name": "CarmillaSpring",
  "start_url": "./?api=spring",
  "scope": "./",
  "display": "standalone",
  "background_color": "#ffffff",
  "theme_color": "#000000",
  "icons": [
    {
      "src": "./icon-192.png",
      "sizes": "192x192",
      "type": "image/png"
    },
    {
      "src": "./icon-512.png",
      "sizes": "512x512",
      "type": "image/png"
    }
  ]
}""")

            val springConfig = File(outDir, "app-config-spring.json")
            springConfig.writeText("""{
  "sku": "${key ?: springSpec["sku"]}",
  "tenantId": "$springTenantId",
  "backend": {
    "kind": "SPRING",
    "apiRoot": "${if (sole == null) "http://localhost:8081" else springBackend["apiRoot"]}",
    "allowedAuthHosts": ${groovy.json.JsonOutput.toJson(if (sole == null) listOf("localhost", "127.0.0.1") else springBackend["allowedAuthHosts"])}
  },
  "features": $springFeatures
}""")

            val springSw = File(outDir, "sw-spring.js")
            springSw.writeText("""
const CACHE_PREFIX = 'carmilla-cache-spring:' + encodeURIComponent('${springTenantId}') + ':' + encodeURIComponent(self.registration.scope) + ':';
const CACHE_NAME = CACHE_PREFIX + 'v9';
const SENSITIVE_PATHS = ['/auth', '/account', '/profile', '/address', '/favorite', '/support', '/order', '/payment', '/message', '/health', '/clinic', '/psych'];
const APP_SHELL_URLS = ['./', './index.html', './composeApp.js', './styles.css', './icon-192.png', './icon-512.png', './offline.html']
  .map(path => new URL(path, self.registration.scope).toString());
const APP_SHELL_PATHS = new Set(APP_SHELL_URLS.map(url => new URL(url).pathname));
const INDEX_URL = new URL('./index.html', self.registration.scope).toString();
const OFFLINE_URL = new URL('./offline.html', self.registration.scope).toString();
const OFFLINE_PATH = new URL(OFFLINE_URL).pathname;
const ROOT_PATH = new URL('./', self.registration.scope).pathname;
const INDEX_PATH = new URL(INDEX_URL).pathname;
const PUBLIC_CONTENT_PATHS = ['/catalog', '/content'];

function isSensitiveRequest(request, url) {
  const path = url.pathname.toLowerCase();
  return SENSITIVE_PATHS.some(prefix => path.includes(prefix))
    || request.headers.has('authorization')
    || url.searchParams.has('token')
    || url.searchParams.has('access_token');
}

function isCacheablePublicRequest(request, url) {
  if (request.method !== 'GET' || url.origin !== self.location.origin || isSensitiveRequest(request, url)) return false;
  return APP_SHELL_PATHS.has(url.pathname)
    || PUBLIC_CONTENT_PATHS.some(prefix => url.pathname === prefix || url.pathname.startsWith(prefix + '/'));
}

function offlineResponse() {
  return new Response(JSON.stringify({ error: 'offline', message: 'عملیات در حالت آفلاین امکان‌پذیر نیست.' }), {
    headers: { 'Content-Type': 'application/json' }, status: 503
  });
}

self.addEventListener('message', function(event) {
  if (event.data && event.data.type === 'CARMILLA_LOGOUT') {
    // Retain only the exact, preinstalled public files for offline recovery.
    event.waitUntil(caches.open(CACHE_NAME).then(async cache => {
      const entries = await cache.keys();
      await Promise.all(entries.filter(req => !APP_SHELL_URLS.includes(req.url)).map(req => cache.delete(req)));
    }));
    return;
  }
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      return cache.addAll(APP_SHELL_URLS).then(function() {
        if (!self.registration.active) return self.skipWaiting();
      });
    })
  );
});

self.addEventListener('fetch', function(event) {
  const requestUrl = new URL(event.request.url);
  const isSensitive = isSensitiveRequest(event.request, requestUrl);
  
  if (isSensitive || event.request.method !== 'GET') {
    event.respondWith(fetch(event.request).catch(offlineResponse));
    return;
  }

  if (!isCacheablePublicRequest(event.request, requestUrl)) {
    if (event.request.mode === 'navigate' && !isSensitive && requestUrl.origin === self.location.origin) {
      event.respondWith(
        fetch(event.request).catch(function() {
          return caches.match(OFFLINE_URL, { cacheName: CACHE_NAME });
        })
      );
      return;
    }
    event.respondWith(fetch(event.request));
    return;
  }

  if (event.request.mode === 'navigate') {
    if (requestUrl.pathname === OFFLINE_PATH) {
      event.respondWith(
        caches.match(OFFLINE_URL, { cacheName: CACHE_NAME }).then(function(response) {
          return response || fetch(event.request);
        })
      );
      return;
    }
    if (requestUrl.pathname === ROOT_PATH || requestUrl.pathname === INDEX_PATH) {
      event.respondWith(
        // Cached HTML alone cannot start Compose without the live bootstrap and configuration.
        fetch(event.request).catch(function() {
          return caches.match(OFFLINE_URL, { cacheName: CACHE_NAME });
        })
      );
      return;
    }
    // Serve static shell assets (e.g. icons) directly instead of rewriting to index.html.
    event.respondWith(
      caches.match(event.request, { cacheName: CACHE_NAME }).then(function(response) {
        return response || fetch(event.request);
      }).catch(function() {
        return caches.match(OFFLINE_URL, { cacheName: CACHE_NAME });
      })
    );
    return;
  }

  event.respondWith(
    caches.match(event.request, { cacheName: CACHE_NAME }).then(function(response) {
      if (response) {
        return response;
      }
      return fetch(event.request).then(function(networkResponse) {
        if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic'
            && !networkResponse.redirected && !/private|no-store/i.test(networkResponse.headers.get('Cache-Control') || '')) {
          const responseToCache = networkResponse.clone();
          return caches.open(CACHE_NAME)
            .then(cache => cache.put(event.request, responseToCache))
            .then(() => networkResponse, () => networkResponse);
        }
        return networkResponse;
      });
    })
  );
});

function notificationTarget(value) {
  const home = new URL('?api=spring', self.registration.scope).href;
  const contact = new URL('#/contact', home).href;
  return value === '#/contact' || value === contact ? contact : home;
}

self.addEventListener('push', function(event) {
  let target;
  try {
    target = event.data?.json()?.url;
  } catch (error) {
    // Invalid payloads use the same generic notice.
  }
  event.waitUntil(self.registration.showNotification('پیام جدید', {
    body: 'شما یک پیام جدید دارید',
    icon: new URL('./icon-192.png', self.registration.scope).href,
    data: { url: notificationTarget(target) }
  }));
});

self.addEventListener('notificationclick', function(event) {
  event.notification.close();
  event.waitUntil(clients.openWindow(notificationTarget(event.notification.data?.url)));
});

self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(cacheNames) {
      return Promise.all(
        cacheNames.map(function(cacheName) {
          if (cacheName.startsWith(CACHE_PREFIX) && cacheName !== CACHE_NAME) {
            return caches.delete(cacheName);
          }
        })
      ).then(function() {
        return self.clients.claim();
      });
    })
  );
});
""")

        }
        File(outDir, "sw.js").writeText("""
// Legacy entrypoint retained only so generated distributions never contain an
// unrestricted cache-all worker. The active PWA profiles register sw-wp.js or
// sw-spring.js instead.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', event => event.respondWith(fetch(event.request)));
""")
    }
}

kotlin.sourceSets.getByName("jsMain") {
    resources.srcDir(generatePwaFiles.map { it.outputs.files.singleFile })
}
