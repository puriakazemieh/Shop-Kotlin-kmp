import groovy.json.JsonSlurper
import groovy.json.JsonOutput
import com.android.build.api.dsl.androidLibrary
import java.net.URI
import java.util.Base64
import org.jetbrains.compose.desktop.application.dsl.TargetFormat
import org.jetbrains.kotlin.gradle.dsl.JvmTarget

plugins {
    id("carmilla.compose.application")
}

val desktopAndWebVersion = "1.0.0"

val manifestTrustFile = providers.gradleProperty("carmillaManifestTrustFile").map { rootProject.file(it) }
val generateBundledManifestTrust by tasks.registering {
    val output = layout.buildDirectory.dir("generated/source/manifestTrust/kotlin")
    inputs.files(manifestTrustFile.map { listOf(it) }.orElse(emptyList())).withPathSensitivity(PathSensitivity.NONE)
    inputs.property("bundled", manifestTrustFile.isPresent)
    outputs.dir(output)

    doLast {
        val source = manifestTrustFile.orNull?.let { file ->
            val record = JsonSlurper().parse(file) as? Map<*, *> ?: error("Invalid Manifest trust record.")
            require(record.keys == setOf("backendProfile", "tenantId", "origin", "keySetVersion", "keys")) {
                "Manifest trust record must contain only the documented public fields."
            }
            val backend = record["backendProfile"]
            require(backend in setOf("WORDPRESS", "SPRING")) { "Invalid Manifest trust backend." }
            val tenant = record["tenantId"] as? String
            val version = record["keySetVersion"] as? String
            require(!tenant.isNullOrBlank() && !version.isNullOrBlank()) { "Invalid Manifest trust tenant or version." }
            val origin = URI(record["origin"] as? String ?: error("Invalid Manifest trust origin."))
            require(origin.scheme in setOf("http", "https") && origin.host != null && origin.userInfo == null &&
                origin.rawPath in setOf("", "/") && origin.rawQuery == null && origin.rawFragment == null &&
                (origin.port == -1 || origin.port in 1..65535)) { "Invalid Manifest trust origin." }
            val keys = record["keys"] as? Map<*, *> ?: error("Invalid Manifest trust pins.")
            require(keys.isNotEmpty()) { "At least one Manifest trust pin is required." }
            val pins = keys.entries.associate { (id, value) ->
                require(id is String && id.matches(Regex("[A-Za-z0-9._-]{1,64}"))) { "Invalid Manifest trust key ID." }
                require(value is String && value.matches(Regex("[A-Za-z0-9_-]{43}"))) { "Invalid Manifest public key." }
                val publicKey = Base64.getUrlDecoder().decode(value)
                require(publicKey.size == 32 && Base64.getUrlEncoder().withoutPadding().encodeToString(publicKey) == value) {
                    "Invalid Manifest public key."
                }
                id to value
            }.toSortedMap()
            fun literal(value: String) = JsonOutput.toJson(value).replace("$", "\\$")
            val entries = pins.entries.joinToString { (id, key) -> "${literal(id)} to ${literal(key)}" }
            "ManifestSigningTrust(BackendKind.$backend, ${literal(tenant)}, ${literal(origin.toString())}, ${literal(version)}, mapOf($entries))"
        } ?: "null"
        val target = output.get().file("com/kazemieh/shop/BundledManifestSigningTrust.kt").asFile
        target.parentFile.mkdirs()
        target.writeText(
            """
            package com.kazemieh.shop

            import com.kazemieh.config.capabilities.BackendKind
            import com.kazemieh.config.capabilities.ManifestSigningTrust

            internal val bundledManifestSigningTrust: ManifestSigningTrust? = $source
            """.trimIndent() + "\n"
        )
    }
}

val generateProductSpecs by tasks.registering {
    val inputFile = rootProject.file("tools/build-config/products.json")
    val outputDir = layout.buildDirectory.dir("generated/source/buildConfig/commonMain/kotlin")
    inputs.file(inputFile)
    inputs.property("appVersion", desktopAndWebVersion)
    outputs.dir(outputDir)

    doLast {
        val outDir = outputDir.get().asFile
        val outFile = File(outDir, "com/kazemieh/shop/GeneratedProductSpecs.kt")
        outFile.parentFile.mkdirs()
        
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
        sb.appendLine("object GeneratedProductSpecs {")
        sb.appendLine("    val specs = mapOf<String, ProductBuildSpec>(")
        
        for ((skuObj, specObj) in sortedEntries) {
            val sku = skuObj as String
            val spec = specObj as Map<*, *>
            require(sku.isNotBlank() && !sku.contains(' ')) { "Invalid SKU: '$sku' in products.json" }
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
            sb.appendLine("            buildIdentity = BuildIdentity(\"com.kazemieh.shop\", \"$desktopAndWebVersion\", 1),")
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
        androidMain { kotlin.srcDir(generateBundledManifestTrust.map { it.outputs.files.singleFile }) }
        androidMain.dependencies {
            implementation(libs.androidx.activity.compose)
            implementation(libs.koin.android)
            implementation(libs.tink.android)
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

        jvmMain { kotlin.srcDir(generateBundledManifestTrust.map { it.outputs.files.singleFile }) }
        jvmMain.dependencies {
            implementation(compose.desktop.currentOs)
            implementation(libs.kotlinx.coroutinesSwing)
        }

        jvmTest.dependencies {
            implementation(kotlin("test"))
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
            modules("jdk.crypto.ec")
            packageName = "com.kazemieh.shop"
            packageVersion = desktopAndWebVersion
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
        val explicitWebConfig = layout.buildDirectory.file("generated/webBuildConfig/resources/app-config.json").get().asFile
        val explicitWebTenant = explicitWebConfig.takeIf { it.isFile }
            ?.let { (JsonSlurper().parse(it) as Map<*, *>)["tenantId"] as String }
        
        // Generate for WP profile (using carmila)
        val carmilaSpec = parsedJson["carmila"] as Map<*, *>
        val wpBackend = carmilaSpec["backendProfile"] as Map<*, *>
        val wpTenant = carmilaSpec["tenant"] as Map<*, *>
        val wpTenantId = explicitWebTenant ?: wpTenant["id"] as String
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
  "sku": "carmila",
  "backend": {
    "kind": "WORDPRESS",
    "apiRoot": "$wpApiRoot",
    "allowedAuthHosts": ["localhost", "127.0.0.1"]
  },
  "features": ["content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"]
}""")

        val wpSw = File(outDir, "sw-wp.js")
        wpSw.writeText("""
const CACHE_PREFIX = 'carmilla-cache:' + encodeURIComponent(${groovy.json.JsonOutput.toJson(wpTenantId)})
  + ':wordpress:' + encodeURIComponent(self.registration.scope) + ':';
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

function matchInCurrentCache(request) {
  return caches.match(request, { cacheName: CACHE_NAME });
}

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
    || PUBLIC_CONTENT_PATHS.some(prefix => url.pathname.startsWith(prefix));
}

function offlineResponse() {
  return new Response(JSON.stringify({ error: 'offline', message: 'عملیات در حالت آفلاین امکان‌پذیر نیست.' }), {
    headers: { 'Content-Type': 'application/json' }, status: 503
  });
}

self.addEventListener('message', function(event) {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      return cache.addAll(APP_SHELL_URLS).then(function() {
        return self.skipWaiting();
      });
    })
  );
});

self.addEventListener('fetch', function(event) {
  const requestUrl = new URL(event.request.url);
  if (event.request.cache === 'no-store' || requestUrl.pathname.endsWith('/client-manifest')) return;
  const isSensitive = isSensitiveRequest(event.request, requestUrl);
  
  if (isSensitive || event.request.method !== 'GET') {
    event.respondWith(fetch(event.request).catch(offlineResponse));
    return;
  }

  if (!isCacheablePublicRequest(event.request, requestUrl)) {
    if (event.request.mode === 'navigate' && !isSensitive && requestUrl.origin === self.location.origin) {
      event.respondWith(
        fetch(event.request).catch(function() {
          return matchInCurrentCache(OFFLINE_URL);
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
        matchInCurrentCache(OFFLINE_URL).then(function(response) {
          return response || fetch(event.request);
        })
      );
      return;
    }
    if (requestUrl.pathname === ROOT_PATH || requestUrl.pathname === INDEX_PATH) {
      event.respondWith(
        matchInCurrentCache(INDEX_URL).then(function(response) {
          return response || fetch(event.request);
        }).catch(function() {
          return matchInCurrentCache(OFFLINE_URL);
        })
      );
      return;
    }
    // Serve static shell assets (e.g. icons) directly instead of rewriting to index.html.
    event.respondWith(
      matchInCurrentCache(event.request).then(function(response) {
        return response || fetch(event.request);
      }).catch(function() {
        return matchInCurrentCache(OFFLINE_URL);
      })
    );
    return;
  }

  event.respondWith(
    matchInCurrentCache(event.request).then(function(response) {
      if (response) {
        return response;
      }
      return fetch(event.request).then(function(networkResponse) {
        if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
          const responseToCache = networkResponse.clone();
          caches.open(CACHE_NAME).then(function(cache) {
            cache.put(event.request, responseToCache);
          });
        }
        return networkResponse;
      });
    })
  );
});

self.addEventListener('push', function(event) {
  let data = { title: 'پیام جدید', body: 'شما یک پیام جدید دارید', url: './' };
  if (event.data) {
    try {
      const payload = event.data.json();
      data.title = payload.title || data.title;
      data.body = payload.body || data.body;
      data.url = payload.url || data.url;
    } catch(e) {}
  }
  const options = {
    body: data.body,
    icon: new URL('./icon-192.png', self.registration.scope).toString(),
    data: { url: data.url }
  };
  event.waitUntil(self.registration.showNotification(data.title, options));
});

self.addEventListener('notificationclick', function(event) {
  event.notification.close();
  if (event.notification.data && event.notification.data.url) {
    event.waitUntil(clients.openWindow(event.notification.data.url));
  }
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

        // Generate for Spring profile (using atris)
        val springSpec = parsedJson["atris"] as Map<*, *>
        val springTenant = springSpec["tenant"] as Map<*, *>
        val springTenantId = explicitWebTenant ?: springTenant["id"] as String
        val springManifest = File(outDir, "manifest-spring.json")
        springManifest.writeText("""{
  "id": "com.kazemieh.shop.spring",
  "name": "Carmilla Spring App",
  "short_name": "CarmillaSpring",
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

        val springConfig = File(outDir, "app-config-spring.json")
        springConfig.writeText("""{
  "sku": "atris",
  "backend": {
    "kind": "SPRING",
    "apiRoot": "http://localhost:8081",
    "allowedAuthHosts": ["localhost", "127.0.0.1"]
  },
  "features": ["content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"]
}""")

        val springSw = File(outDir, "sw-spring.js")
        springSw.writeText("""
const CACHE_PREFIX = 'carmilla-cache:' + encodeURIComponent(${groovy.json.JsonOutput.toJson(springTenantId)})
  + ':spring:' + encodeURIComponent(self.registration.scope) + ':';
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

function matchInCurrentCache(request) {
  return caches.match(request, { cacheName: CACHE_NAME });
}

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
    || PUBLIC_CONTENT_PATHS.some(prefix => url.pathname.startsWith(prefix));
}

function offlineResponse() {
  return new Response(JSON.stringify({ error: 'offline', message: 'عملیات در حالت آفلاین امکان‌پذیر نیست.' }), {
    headers: { 'Content-Type': 'application/json' }, status: 503
  });
}

self.addEventListener('message', function(event) {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      return cache.addAll(APP_SHELL_URLS).then(function() {
        return self.skipWaiting();
      });
    })
  );
});

self.addEventListener('fetch', function(event) {
  const requestUrl = new URL(event.request.url);
  if (event.request.cache === 'no-store' || requestUrl.pathname.endsWith('/client-manifest')) return;
  const isSensitive = isSensitiveRequest(event.request, requestUrl);
  
  if (isSensitive || event.request.method !== 'GET') {
    event.respondWith(fetch(event.request).catch(offlineResponse));
    return;
  }

  if (!isCacheablePublicRequest(event.request, requestUrl)) {
    if (event.request.mode === 'navigate' && !isSensitive && requestUrl.origin === self.location.origin) {
      event.respondWith(
        fetch(event.request).catch(function() {
          return matchInCurrentCache(OFFLINE_URL);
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
        matchInCurrentCache(OFFLINE_URL).then(function(response) {
          return response || fetch(event.request);
        })
      );
      return;
    }
    if (requestUrl.pathname === ROOT_PATH || requestUrl.pathname === INDEX_PATH) {
      event.respondWith(
        matchInCurrentCache(INDEX_URL).then(function(response) {
          return response || fetch(event.request);
        }).catch(function() {
          return matchInCurrentCache(OFFLINE_URL);
        })
      );
      return;
    }
    // Serve static shell assets (e.g. icons) directly instead of rewriting to index.html.
    event.respondWith(
      matchInCurrentCache(event.request).then(function(response) {
        return response || fetch(event.request);
      }).catch(function() {
        return matchInCurrentCache(OFFLINE_URL);
      })
    );
    return;
  }

  event.respondWith(
    matchInCurrentCache(event.request).then(function(response) {
      if (response) {
        return response;
      }
      return fetch(event.request).then(function(networkResponse) {
        if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
          const responseToCache = networkResponse.clone();
          caches.open(CACHE_NAME).then(function(cache) {
            cache.put(event.request, responseToCache);
          });
        }
        return networkResponse;
      });
    })
  );
});

self.addEventListener('push', function(event) {
  let data = { title: 'پیام جدید', body: 'شما یک پیام جدید دارید', url: './' };
  if (event.data) {
    try {
      const payload = event.data.json();
      data.title = payload.title || data.title;
      data.body = payload.body || data.body;
      data.url = payload.url || data.url;
    } catch(e) {}
  }
  const options = {
    body: data.body,
    icon: new URL('./icon-192.png', self.registration.scope).toString(),
    data: { url: data.url }
  };
  event.waitUntil(self.registration.showNotification(data.title, options));
});

self.addEventListener('notificationclick', function(event) {
  event.notification.close();
  if (event.notification.data && event.notification.data.url) {
    event.waitUntil(clients.openWindow(event.notification.data.url));
  }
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

val webBuildSpecFile = providers.gradleProperty("carmillaWebBuildSpecFile").map { rootProject.file(it) }
val webBuildConfigSource = layout.buildDirectory.dir("generated/webBuildConfig/kotlin")
val webBuildConfigResources = layout.buildDirectory.dir("generated/webBuildConfig/resources")
val generateWebBuildConfig by tasks.registering {
    val catalogFile = rootProject.file("tools/build-config/products.json")
    inputs.file(catalogFile)
    inputs.files(webBuildSpecFile.map { listOf(it) }.orElse(emptyList())).withPathSensitivity(PathSensitivity.NONE)
    inputs.property("explicitWebBuild", webBuildSpecFile.isPresent)
    outputs.dirs(webBuildConfigSource, webBuildConfigResources)

    doLast {
        val configFile = webBuildConfigResources.get().file("app-config.json").asFile
        configFile.parentFile.mkdirs()
        // A change from an explicit build to local development must not retain the previous tenant.
        if (configFile.exists()) check(configFile.delete()) { "Cannot clear the previous generated Web config." }

        val config = webBuildSpecFile.orNull?.let { file ->
            val spec = JsonSlurper().parse(file) as? Map<*, *> ?: error("Invalid Web BuildSpec.")
            require(spec.keys == setOf("schemaVersion", "environment", "platform", "sku", "tenantId", "backend", "features")) {
                "Web BuildSpec must contain only the documented public fields."
            }
            require(spec["schemaVersion"] == 1) { "Unsupported Web BuildSpec version." }
            val environment = spec["environment"]
            require(environment in setOf("release", "fixture")) { "Invalid Web BuildSpec environment." }
            require(spec["platform"] in setOf("WEB", "PWA")) { "Invalid Web BuildSpec platform." }
            val tenant = spec["tenantId"]
            require(tenant is String && tenant.matches(Regex("[A-Za-z0-9][A-Za-z0-9._-]{0,127}"))) { "Invalid Web tenant ID." }
            require(environment != "release" || tenant !in setOf("local-default", "test")) { "Release requires a tenant identity." }
            val catalog = JsonSlurper().parse(catalogFile) as Map<*, *>
            val product = catalog[spec["sku"]] as? Map<*, *> ?: error("Unknown Web BuildSpec SKU.")
            require(product["productKind"] == "APP") { "Web BuildSpec requires an app SKU." }
            val ceiling = (product["compiledFeatureIds"] as List<*>).filterIsInstance<String>().toSet()
            val requested = spec["features"] as? List<*> ?: error("Invalid Web BuildSpec features.")
            require(requested.toSet().size == requested.size && requested.all { it is String && it in ceiling }) {
                "Web BuildSpec features must be unique and within the catalog ceiling."
            }

            val backend = spec["backend"] as? Map<*, *> ?: error("Invalid Web BuildSpec backend.")
            require(backend.keys == setOf("kind", "apiRoot", "assetRoot", "allowedAuthHosts", "manifestPath")) {
                "Web BuildSpec backend must contain only the documented public fields."
            }
            require(backend["kind"] in setOf("WORDPRESS", "SPRING")) { "Unsupported Web backend kind." }
            val fixture = environment == "fixture"
            val dnsName = Regex("(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?")
            fun validHost(host: String): Boolean = if (fixture) {
                host in setOf("localhost", "127.0.0.1")
            } else {
                dnsName.matches(host) && host.substringAfterLast('.') !in setOf("localhost", "local", "lan", "internal")
            }
            val pathPattern = Regex("(?:/[A-Za-z0-9._~-]+)*/?")
            fun validPath(path: String): Boolean = pathPattern.matches(path) && path.split('/').none { it == "." || it == ".." }
            fun endpoint(field: String): URI {
                val raw = backend[field] as? String ?: error("Missing Web $field.")
                val uri = runCatching { URI(raw) }.getOrNull() ?: error("Invalid Web $field.")
                require((uri.scheme == "https" || (fixture && uri.scheme == "http")) &&
                    uri.host?.lowercase()?.let(::validHost) == true && uri.rawUserInfo == null &&
                    uri.rawQuery == null && uri.rawFragment == null && validPath(uri.rawPath ?: "") &&
                    (uri.port == -1 || uri.port in 1..65535)) { "Invalid Web $field." }
                return uri
            }
            val apiRoot = endpoint("apiRoot")
            val assetRoot = endpoint("assetRoot")
            val rawHosts = backend["allowedAuthHosts"] as? List<*> ?: error("Invalid Web auth hosts.")
            val authHosts = rawHosts.filterIsInstance<String>().map { it.lowercase() }.toSortedSet()
            require(authHosts.size == rawHosts.size && authHosts.all(::validHost) && apiRoot.host.lowercase() in authHosts) {
                "Web auth hosts must be explicit, distinct, and include the API hostname."
            }
            val manifestPath = backend["manifestPath"]
            require(manifestPath is String && manifestPath.length > 1 && manifestPath.startsWith('/') && validPath(manifestPath)) {
                "Invalid Web Manifest path."
            }
            JsonOutput.toJson(linkedMapOf(
                "schemaVersion" to 1,
                "environment" to environment,
                "platform" to spec["platform"],
                "sku" to spec["sku"],
                "tenantId" to tenant,
                "branding" to product["branding"],
                "backend" to linkedMapOf(
                    "kind" to backend["kind"],
                    "apiRoot" to (apiRoot.toASCIIString().trimEnd('/') + "/"),
                    "assetRoot" to assetRoot.toASCIIString(),
                    "allowedAuthHosts" to authHosts,
                    "contractVersion" to 1,
                    "manifestPath" to manifestPath,
                ),
                "features" to requested.filterIsInstance<String>().sorted(),
                "compiledFeatureIds" to ceiling.sorted(),
            ))
        }
        if (config != null) configFile.writeText(config + "\n")
        val code = config?.let { JsonOutput.toJson(it).replace("$", "\\$") } ?: "null"
        val target = webBuildConfigSource.get().file("com/kazemieh/shop/BundledWebBuildConfig.kt").asFile
        target.parentFile.mkdirs()
        target.writeText("package com.kazemieh.shop\n\ninternal val bundledWebBuildConfigJson: String? = $code\n")
        val profile = config?.let(JsonOutput::toJson) ?: "null"
        webBuildConfigResources.get().file("web-build-profile.js").asFile.writeText("export default $profile;\n")
    }
}

kotlin.sourceSets.getByName("jsMain") {
    resources.srcDir(generatePwaFiles.map { it.outputs.files.singleFile })
    resources.srcDir(generateWebBuildConfig.map { webBuildConfigResources.get() })
}

generatePwaFiles.configure {
    inputs.dir(generateWebBuildConfig.map { webBuildConfigResources.get() })
}

kotlin.sourceSets.configureEach {
    if (name == "webMain") {
        kotlin.srcDir(generateBundledManifestTrust.map { it.outputs.files.singleFile })
        kotlin.srcDir(generateWebBuildConfig.map { webBuildConfigSource.get() })
    }
}

tasks.named<Copy>("jsProcessResources") {
    filesMatching("index.html") {
        filter { line: String ->
            val file = webBuildConfigResources.get().file("app-config.json").asFile
            if (!file.isFile || "Content-Security-Policy" !in line) line else {
                val config = JsonSlurper().parse(file) as Map<*, *>
                val backend = config["backend"] as Map<*, *>
                fun origin(field: String): String = URI(backend[field] as String).let { "${it.scheme}://${it.rawAuthority}" }
                val assetOrigin = origin("assetRoot")
                val connectOrigins = setOf(origin("apiRoot"), assetOrigin).joinToString(" ")
                line.replace("connect-src 'self' http://localhost:* http://127.0.0.1:*;", "connect-src 'self' $connectOrigins;")
                    .replace("img-src 'self' data: blob:;", "img-src 'self' data: blob: $assetOrigin;")
            }
        }
    }
}
