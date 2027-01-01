package com.kazemieh.shop

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.WindowInsetsSides
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.only
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.safeDrawing
import androidx.compose.foundation.layout.windowInsetsPadding
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.kazemieh.admin.options.adminOptionsModule
import com.kazemieh.admin.orders.adminOrdersModule
import com.kazemieh.admin.products.adminProductsModule
import com.kazemieh.admin.wallet.adminWalletModule
import com.kazemieh.admin.blog.adminBlogModule
import com.kazemieh.admin.academy.adminAcademyModule
import com.kazemieh.admin.clinic.adminClinicModule
import com.kazemieh.admin.psychtest.adminPsychTestModule
import com.kazemieh.psychtest.psychTestModule
import com.kazemieh.comparison.comparisonModule
import com.kazemieh.auth.authModule
import com.kazemieh.blog.blogModule
import com.kazemieh.cart.cartModule
import com.kazemieh.domain.payment.DistributionChannel
import com.kazemieh.catalog.catalogModule
import com.kazemieh.common.AppLanguage
import com.kazemieh.common.AppThemeMode
import com.kazemieh.common.Telemetry
import com.kazemieh.data.di.dataModule
import com.kazemieh.data.di.platformModule
import com.kazemieh.designsystem.AppTheme
import com.kazemieh.designsystem.ProvideWindowSizeClass
import com.kazemieh.designsystem.brand.BrandConfig
import com.kazemieh.designsystem.brand.BrandRegistry
import com.kazemieh.network.common.ApiConfig
import com.kazemieh.config.capabilities.AssetUrlResolver
import com.kazemieh.config.capabilities.BackendProfile
import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.BootstrapProfiles
import com.kazemieh.config.capabilities.ClientPlatform
import com.kazemieh.config.capabilities.EndpointResolver
import com.kazemieh.config.capabilities.FeatureManifestBootstrapCoordinator
import com.kazemieh.config.capabilities.FeatureUseCaseGuard
import com.kazemieh.config.capabilities.FeatureFlagShadowMode
import com.kazemieh.config.capabilities.FeatureFlagShadowReporter
import com.kazemieh.config.capabilities.InMemoryLastKnownGoodManifestCache
import com.kazemieh.config.capabilities.KtorRemoteManifestTransport
import com.kazemieh.config.capabilities.ManifestBootstrapState
import com.kazemieh.config.capabilities.RemoteFeatureManifestClient
import com.kazemieh.config.capabilities.RemoteManifestTransport
import com.kazemieh.config.capabilities.TenantConfig
import com.kazemieh.navigation.FeatureRouteGuard
import com.kazemieh.config.capabilities.ProfileAssetUrlResolver
import com.kazemieh.config.capabilities.ProfileEndpointResolver
import com.kazemieh.config.capabilities.privateSessionNamespace
import com.kazemieh.config.capabilities.LocalFeatureManifestSource
import com.kazemieh.config.capabilities.EffectiveFeatureStore
import com.kazemieh.config.capabilities.DefaultEffectiveFeatureStore
import com.kazemieh.config.capabilities.CompiledFeatureCeiling
import com.kazemieh.config.capabilities.ProductBuildSpec
import com.kazemieh.details.di.detailsModule
import com.kazemieh.domain.settings.ObserveLanguageUseCase
import com.kazemieh.domain.settings.ObserveThemeModeUseCase
import com.kazemieh.domain.auth.AuthRepository
import com.kazemieh.main.mainModule
import com.kazemieh.navigation.AppNavHost
import com.kazemieh.network.di.networkModule
import com.kazemieh.orders.di.ordersModule
import com.kazemieh.profile.profileModule
import com.kazemieh.settings.settingsModule
import com.kazemieh.support.supportModule
import com.kazemieh.academy.academyModule
import com.kazemieh.clinic.clinicModule
import org.jetbrains.compose.resources.InternalResourceApi
import org.koin.compose.koinInject
import org.koin.core.context.startKoin
import org.koin.dsl.KoinAppDeclaration
import org.koin.core.KoinApplication
import com.russhwolf.settings.Settings
import com.kazemieh.config.capabilities.PrivateSessionNamespace
import kotlinx.coroutines.launch
import kotlin.time.Clock

@OptIn(InternalResourceApi::class)
@Composable
fun App() {
    val observeLanguageUseCase = koinInject<ObserveLanguageUseCase>()
    val observeThemeModeUseCase = koinInject<ObserveThemeModeUseCase>()

    val language by observeLanguageUseCase().collectAsState(AppLanguage.PERSIAN)
    val themeMode by observeThemeModeUseCase().collectAsState(AppThemeMode.LIGHT)

    val brand = koinInject<BrandConfig>()
    val authRepository = koinInject<AuthRepository>()
    val bootstrapCoordinator = koinInject<FeatureManifestBootstrapCoordinator>()
    val featureStore = koinInject<EffectiveFeatureStore>()
    val routeGuard = koinInject<FeatureRouteGuard>()
    var bootstrapState by remember { mutableStateOf<ManifestBootstrapState>(bootstrapCoordinator.state) }
    var sessionRestoreComplete by remember { mutableStateOf(false) }
    val scope = rememberCoroutineScope()

    LaunchedEffect(bootstrapCoordinator) {
        val state = bootstrapCoordinator.load()
        featureStore.update(state)
        bootstrapState = state
    }

    LaunchedEffect(authRepository) {
        // JS credentials are deliberately in-memory. A new PWA instance must
        // prove its server-owned HttpOnly cookie before exposing prior state.
        try {
            authRepository.restoreSession()
        } finally {
            // A malformed or unavailable browser response must never leave
            // the whole application on the startup spinner.
            sessionRestoreComplete = true
        }
    }

    AppTheme(
        themeMode = themeMode,
        language = language,
        brandColors = brand.colors
    ) {
        ProvideWindowSizeClass {
            when (val state = bootstrapState) {
                ManifestBootstrapState.Loading ->
                    Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator()
                    }
                is ManifestBootstrapState.Ready -> {
                    if (!sessionRestoreComplete) {
                        Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                            CircularProgressIndicator()
                        }
                    } else AppNavHost(routeGuard = routeGuard)
                }
                is ManifestBootstrapState.Error -> {
                    if (!sessionRestoreComplete) {
                        Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                            CircularProgressIndicator()
                        }
                    } else {
                        Column(
                            Modifier.fillMaxSize().windowInsetsPadding(
                                WindowInsets.safeDrawing.only(WindowInsetsSides.Top + WindowInsetsSides.Horizontal)
                            )
                        ) {
                            Surface(
                                color = MaterialTheme.colorScheme.errorContainer,
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Column(
                                    Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 10.dp),
                                    horizontalAlignment = Alignment.CenterHorizontally
                                ) {
                                    Text(
                                        "پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.",
                                        color = MaterialTheme.colorScheme.onErrorContainer
                                    )
                                    Button(onClick = { scope.launch {
                                        val state = bootstrapCoordinator.retry()
                                        featureStore.update(state)
                                        bootstrapState = state
                                    } }) {
                                        Text("تلاش دوباره")
                                    }
                                }
                            }
                            Box(Modifier.weight(1f).fillMaxWidth()) {
                                AppNavHost(routeGuard = routeGuard)
                            }
                        }
                    }
                }
            }
        }
    }
}

fun initKoin(
    sku: String,
    apiBaseUrlOverride: String? = null,
    telemetryClient: String = "web",
    androidBackend: String? = null,
    desktopTenant: TenantConfig? = null,
    config: KoinAppDeclaration? = null
) {
    val startup = kotlin.time.TimeSource.Monotonic.markNow()
    val android = androidBackend?.let { androidProductConfig(sku, it) }
    val selectedSpec = android?.spec ?: GeneratedProductSpecs.specs[sku] ?: throw IllegalStateException("Unknown SKU: $sku")
    val spec = if (desktopTenant == null) selectedSpec else selectedSpec.copy(
        platform = ClientPlatform.DESKTOP,
        tenant = desktopTenant,
    )
    
    val brand = com.kazemieh.designsystem.brand.BrandRegistry.byId(spec.branding.id)
    val validatedOverride = apiBaseUrlOverride?.let {
        com.kazemieh.network.common.ApiOriginValidator.validateOriginOverride(
            candidateUrl = it,
            allowedHosts = spec.backendProfile.allowedAuthHosts,
            isRelease = com.kazemieh.network.common.PlatformConfig.isReleaseBuild
        )
    }
    ApiConfig.baseUrlOverride = validatedOverride ?: spec.backendProfile.apiRoot
    val tenantConfig = spec.tenant
    val backendProfile = spec.backendProfile.copy(apiRoot = ApiConfig.baseUrl)

    val application: KoinApplication = startKoin {
        printLogger()
        config?.invoke(this)
        modules(
            org.koin.dsl.module {
                single<ProductBuildSpec> { spec }
                single {
                    when {
                        desktopTenant != null -> DistributionChannel.DESKTOP
                        android == null -> DistributionChannel.WEB
                        GeneratedProductSpecs.isPlayDistribution -> DistributionChannel.ANDROID_PLAY
                        else -> DistributionChannel.ANDROID_DIRECT
                    }
                }
                single { brand }
                single { backendProfile }
                single { tenantConfig }
                single { get<BackendProfile>().privateSessionNamespace(get<TenantConfig>().id) }
                single<EndpointResolver> { ProfileEndpointResolver(get()) }
                single<AssetUrlResolver> { ProfileAssetUrlResolver(get()) }
                single { TelemetryTransport(get<EndpointResolver>()) }
                single<RemoteManifestTransport> { KtorRemoteManifestTransport(get()) }
                single { InMemoryLastKnownGoodManifestCache(ceiling = get()) }
                single {
                    RemoteFeatureManifestClient(
                        profile = get(),
                        expectedTenantId = get<TenantConfig>().id,
                        transport = get(),
                        ceiling = get()
                    )
                }
                single<FeatureFlagShadowReporter> { FeatureFlagShadowReporter { } }
                single { FeatureFlagShadowMode(get()) }
                single {
                    CompiledFeatureCeiling(get<ProductBuildSpec>().compiledFeatureIds)
                }
                single {
                    val localConfig = android?.local ?: GeneratedProductSpecs.localConfigs[sku] ?: throw IllegalStateException("Unknown SKU local config: $sku")
                    val local = if (desktopTenant == null) localConfig else localConfig.copy(tenantId = desktopTenant.id)
                    val source = LocalFeatureManifestSource(local, ceiling = get())
                    source.resolveFor(get<ProductBuildSpec>().backendProfile.kind)
                }
                single<EffectiveFeatureStore> { DefaultEffectiveFeatureStore(get(), get()) }
                single { FeatureUseCaseGuard(get<EffectiveFeatureStore>()) }
                single { FeatureRouteGuard(get<EffectiveFeatureStore>()) }
                single {
                    FeatureManifestBootstrapCoordinator(
                        localFeatures = get(),
                        remoteClient = get(),
                        cache = get(),
                        namespace = get(),
                        nowEpochMillis = { Clock.System.now().toEpochMilliseconds() },
                        shadowMode = get()
                    )
                }
            },
            platformModule(),
            networkModule,
            dataModule,
            mainModule,
            authModule,
            profileModule,
            cartModule,
            catalogModule,
            settingsModule,
            adminProductsModule,
            adminOrdersModule,
            adminOptionsModule,
            adminWalletModule,
            adminBlogModule,
            adminAcademyModule,
            adminClinicModule,
            adminPsychTestModule,
            psychTestModule,
            comparisonModule,
            blogModule,
            detailsModule,
            ordersModule,
            supportModule,
            academyModule,
            clinicModule
        )
    }

    val settings = application.koin.get<Settings>()
    val namespace = application.koin.get<PrivateSessionNamespace>()
    val consent = namespace.key("telemetry_consent_v2")
    val checkpoint = namespace.key("diagnostics_since")
    val duration = namespace.key("startup_100ms")
    val enabled = settings.getBoolean(consent, false)
    Telemetry.configure(
        optedIn = enabled,
        client = telemetryClient,
        tenantId = tenantConfig.id,
        persistConsent = {
            settings.putBoolean(consent, it)
            if (it) {
                settings.putLong(checkpoint, Clock.System.now().toEpochMilliseconds())
            } else {
                settings.remove(checkpoint)
                settings.remove(duration)
            }
        },
        dispatch = { application.koin.get<TelemetryTransport>().send(it) }
    )
    if (enabled && telemetryClient == "android") {
        // Keep the boot duration bucket on device. The wire contract only allows aggregate events.
        settings.putLong(duration, startup.elapsedNow().inWholeMilliseconds / 100)
        val since = settings.getLong(checkpoint, Long.MAX_VALUE)
        settings.putLong(checkpoint, Clock.System.now().toEpochMilliseconds())
        if (runCatching { hadRecentCrash(application.koin, since) }.getOrDefault(false)) {
            Telemetry.logEvent(com.kazemieh.common.AnalyticsEvent("app_error", isError = true))
        }
    }
    Telemetry.logEvent(com.kazemieh.common.AnalyticsEvent("app_activated"))
}
