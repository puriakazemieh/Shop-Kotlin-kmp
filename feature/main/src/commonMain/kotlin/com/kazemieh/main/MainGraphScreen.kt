package com.kazemieh.main

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.systemBarsPadding
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.derivedStateOf
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.ExperimentalComposeUiApi
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import com.kazemieh.cart.CartScreen
import com.kazemieh.catalog.ProductsOverviewScreen
import com.kazemieh.catalog.SearchScreen
import com.kazemieh.common.Screen
import com.kazemieh.config.capabilities.EffectiveFeatureStore
import com.kazemieh.designsystem.brand.BrandConfig
import com.kazemieh.designsystem.messagebar.ContentWithMessageBar
import com.kazemieh.designsystem.messagebar.rememberMessageBarState
import com.kazemieh.designsystem.windowSizeClass
import com.kazemieh.main.component.BottomBar
import com.kazemieh.main.component.BottomBarDestination
import com.kazemieh.main.component.HomeTopBar
import com.kazemieh.main.component.SideNavRail
import com.kazemieh.main.component.SideNavRailConfig
import com.kazemieh.main.component.TitleTopBar
import kotlinx.coroutines.flow.collectLatest
import org.jetbrains.compose.resources.stringResource
import org.koin.compose.koinInject
import org.koin.compose.viewmodel.koinViewModel

@OptIn(ExperimentalMaterial3Api::class, ExperimentalComposeUiApi::class)
@Composable
fun MainGraphScreen(
    showCart: Boolean = false,
    viewModel: MainViewModel = koinViewModel(),
    navigateToAuth: () -> Unit,
    navigateToProfile: () -> Unit,
    navigateToSettings: () -> Unit,
    navigateToContactUs: () -> Unit,
    navigateToAdminPanel: () -> Unit,
    navigateToBlog: () -> Unit,
    navigateToBlogDetail: (String) -> Unit,
    navigateToDetails: (String) -> Unit,
    navigateToCategorySearch: (Long, String) -> Unit,
    navigateToCheckout: (Double) -> Unit,
    navigateToMyOrders: () -> Unit,
    navigateToWallet: () -> Unit,
    navigateToFavorites: () -> Unit,
    navigateToCustomerClub: () -> Unit,
    navigateToMyCourses: () -> Unit = {},
    navigateToCourseCatalog: () -> Unit = {},
    navigateToCertificates: () -> Unit = {},
    navigateToMyAppointments: () -> Unit = {},
    navigateToTherapistCatalog: () -> Unit = {},
    navigateToPsychTests: () -> Unit = {},
    navigateToComparison: () -> Unit = {},
    navigateToFreeCourses: () -> Unit = {},
    navigateToBundles: () -> Unit = {},
    navigateToReferral: () -> Unit = {},
    navigateToRecurringOrders: () -> Unit = {},
    navigateToMembership: () -> Unit = {},
    navigateToShoppingAssistant: () -> Unit = {},
    navigateToCourseDetail: (String) -> Unit = {},
    navigateToTherapistDetail: (String) -> Unit = {},
    navigateToPlacementQuiz: () -> Unit = {},
    navigateToCertificateVerify: () -> Unit = {},
    navigateToHomework: () -> Unit = {},
    navigateToJournal: () -> Unit = {},
    navigateToTherapistMatch: () -> Unit = {},
) {
    val state by viewModel.state.collectAsState()
    val brand = koinInject<BrandConfig>()
    val store = koinInject<EffectiveFeatureStore>()
    val features by store.features.collectAsState()
    val navController = rememberNavController()

    val visibleDestinations =
        remember(features) {
            if (features.isEnabled("commerce.core")) {
                BottomBarDestination.entries
            } else {
                BottomBarDestination.entries.filter { it != BottomBarDestination.Cart }
            }
        }

    // Switch to cart if needed when screen is loaded and commerce is enabled
    LaunchedEffect(showCart, features) {
        if (showCart && features.isEnabled("commerce.core")) {
            navController.navigate(Screen.Cart) {
                popUpTo(Screen.ProductsOverview) { saveState = true }
                launchSingleTop = true
                restoreState = true
            }
        }
    }
    val currentRoute = navController.currentBackStackEntryAsState()
    val selectedDestination by remember {
        derivedStateOf {
            resolveSelectedDestination(
                currentRoute.value
                    ?.destination
                    ?.route
                    .toString(),
            )
        }
    }

    val messageBarState = rememberMessageBarState()

    LaunchedEffect(Unit) {
        viewModel.effect.collectLatest { effect ->
            when (effect) {
                is MainEffect.NavigateToAuth -> navigateToAuth()
                is MainEffect.ShowError -> {
                    effect.message.let { messageBarState.addError(it) }
                }
            }
        }
    }

    val window = windowSizeClass()
    val isLarge = window.isLarge

    // ناوبریِ مشترکِ تب‌ها (هم نوارِ پایینِ موبایل هم نوارِ کناریِ دسکتاپ از این استفاده می‌کنند)
    val onSelectDestination: (BottomBarDestination) -> Unit = { destination ->
        navController.navigate(destination.screen) {
            launchSingleTop = true
            popUpTo<Screen.ProductsOverview> {
                saveState = true
                inclusive = false
            }
            restoreState = true
        }
    }

    // Automatically navigate away from Cart if commerce is dynamically disabled
    LaunchedEffect(features) {
        if (!features.isEnabled("commerce.core") && selectedDestination == BottomBarDestination.Cart) {
            onSelectDestination(BottomBarDestination.ProductsOverview)
        }
    }

    // نوارِ بالا بر اساسِ تبِ فعال — در هر دو چیدمان مشترک است
    val topBar: @Composable () -> Unit = {
        when (selectedDestination) {
            BottomBarDestination.ProductsOverview -> HomeTopBar(brand = brand)
            // صفحه‌ی جستجو هدر و فیلدِ جستجوی خودش را دارد
            BottomBarDestination.Search -> {}
            else -> TitleTopBar(title = stringResource(selectedDestination.title))
        }
    }

    // میزبانِ ناوبریِ تب‌ها — یک بار تعریف می‌شود و در هر دو چیدمان (موبایل/بزرگ) بازاستفاده می‌گردد
    val tabNavHost: @Composable (Modifier) -> Unit = { hostModifier ->
        NavHost(
            modifier = hostModifier,
            navController = navController,
            startDestination = Screen.ProductsOverview,
        ) {
            composable<Screen.ProductsOverview> {
                ProductsOverviewScreen(
                    navigateToDetails = navigateToDetails,
                    navigateToCategorySearch = navigateToCategorySearch,
                    navigateToBlogDetail = navigateToBlogDetail,
                    navigateToAuth = navigateToAuth,
                    navigateToCourseDetail = navigateToCourseDetail,
                    navigateToCourseCatalog = navigateToCourseCatalog,
                    navigateToTherapistDetail = navigateToTherapistDetail,
                    navigateToTherapistCatalog = navigateToTherapistCatalog,
                    navigateToPsychTestCatalog = navigateToPsychTests,
                )
            }
            composable<Screen.Search> {
                SearchScreen(
                    navigateToDetails = navigateToDetails,
                    navigateToAuth = navigateToAuth,
                )
            }
            composable<Screen.Cart> {
                CartScreen(navigateToCheckout = navigateToCheckout)
            }
            composable<Screen.Categories> {
                MoreScreen(
                    user =
                        MoreScreenUser(
                            isLoggedIn = state.isLoggedIn,
                            isAdmin = state.isAdmin && features.isEnabled("admin.mobile"),
                            userName = state.userName,
                            userPhone = state.userPhone,
                        ),
                    flags =
                        MoreScreenFlags(
                            showAcademy = features.isEnabled("academy.core"),
                            showClinic = features.isEnabled("clinic.therapists") || features.isEnabled("clinic.booking"),
                            showPsychTests = features.isEnabled("psych.tests"),
                            showComparison = features.isEnabled("commerce.physical"),
                            showFreeCourses = features.isEnabled("academy.core"),
                            showBundles = features.isEnabled("commerce.core"),
                            showRecurringOrders = features.isEnabled("commerce.core"),
                            showShoppingAssistant = features.isEnabled("commerce.core"),
                        ),
                    actions =
                        MoreScreenActions(
                            onLoginClick = navigateToAuth,
                            onEditProfileClick = navigateToProfile,
                            onCustomerClubClick = navigateToCustomerClub,
                            onSupportClick = navigateToContactUs,
                            onSettingsClick = navigateToSettings,
                            onAdminPanelClick = navigateToAdminPanel,
                            onMyCoursesClick = navigateToMyCourses,
                            onBrowseCoursesClick = navigateToCourseCatalog,
                            onCertificatesClick = navigateToCertificates,
                            onMyAppointmentsClick = navigateToMyAppointments,
                            onBrowseTherapistsClick = navigateToTherapistCatalog,
                            onPsychTestsClick = navigateToPsychTests,
                            onComparisonClick = navigateToComparison,
                            onFreeCoursesClick = navigateToFreeCourses,
                            onBundlesClick = navigateToBundles,
                            onReferralClick = navigateToReferral,
                            onRecurringOrdersClick = navigateToRecurringOrders,
                            onMembershipClick = navigateToMembership,
                            onShoppingAssistantClick = navigateToShoppingAssistant,
                            onPlacementQuizClick = navigateToPlacementQuiz,
                            onCertificateVerifyClick = navigateToCertificateVerify,
                            onHomeworkClick = navigateToHomework,
                            onJournalClick = navigateToJournal,
                            onTherapistMatchClick = navigateToTherapistMatch,
                        ),
                )
            }
        }
    }

    Box(
        modifier =
            Modifier
                .fillMaxSize()
                .background(MaterialTheme.colorScheme.surface)
                .systemBarsPadding(),
    ) {
        if (isLarge) {
            // ----- چیدمانِ صفحاتِ بزرگ (تبلت/لپ‌تاپ/دسکتاپ/وب): نوارِ کناری به‌جای نوارِ پایین -----
            Row(modifier = Modifier.fillMaxSize()) {
                SideNavRail(
                    cartItemCount = state.cartItemCount,
                    selected = selectedDestination,
                    onSelect = onSelectDestination,
                    config =
                        SideNavRailConfig(
                            expanded = window.isExpanded,
                            destinations = visibleDestinations,
                        ),
                )
                Scaffold(
                    modifier = Modifier.weight(1f),
                    containerColor = MaterialTheme.colorScheme.surface,
                    topBar = topBar,
                ) { padding ->
                    ContentWithMessageBar(
                        modifier =
                            Modifier
                                .fillMaxSize()
                                .padding(
                                    top = padding.calculateTopPadding(),
                                    bottom = padding.calculateBottomPadding(),
                                ),
                        messageBarState = messageBarState,
                    ) {
                        tabNavHost(Modifier.fillMaxSize())
                    }
                }
            }
        } else {
            // ----- چیدمانِ موبایل: نوارِ پایینِ شناور -----
            Scaffold(
                containerColor = MaterialTheme.colorScheme.surface,
                topBar = topBar,
            ) { padding ->
                ContentWithMessageBar(
                    modifier =
                        Modifier
                            .fillMaxSize()
                            .padding(
                                top = padding.calculateTopPadding(),
                                bottom = padding.calculateBottomPadding(),
                            ),
                    messageBarState = messageBarState,
                ) {
                    Column(modifier = Modifier.fillMaxSize()) {
                        tabNavHost(Modifier.weight(1f))

                        Spacer(modifier = Modifier.height(12.dp))
                        Box(
                            modifier =
                                Modifier
                                    .fillMaxWidth()
                                    .padding(all = 12.dp),
                            contentAlignment = Alignment.Center,
                        ) {
                            BottomBar(
                                cartItemCount = state.cartItemCount,
                                selected = selectedDestination,
                                onSelect = onSelectDestination,
                                destinations = visibleDestinations,
                            )
                        }
                    }
                }
            }
        }
    }
}

private fun resolveSelectedDestination(route: String): BottomBarDestination =
    when {
        route.contains(BottomBarDestination.ProductsOverview.screen.toString()) -> BottomBarDestination.ProductsOverview
        route.contains(BottomBarDestination.Search.screen.toString()) -> BottomBarDestination.Search
        route.contains(BottomBarDestination.Cart.screen.toString()) -> BottomBarDestination.Cart
        route.contains(BottomBarDestination.More.screen.toString()) -> BottomBarDestination.More
        else -> BottomBarDestination.ProductsOverview
    }
