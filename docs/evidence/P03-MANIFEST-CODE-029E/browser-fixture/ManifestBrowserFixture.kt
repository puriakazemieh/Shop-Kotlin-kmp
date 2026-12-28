import com.kazemieh.config.capabilities.EffectiveFeatureStore
import com.kazemieh.config.capabilities.FeatureManifestBootstrapCoordinator
import com.kazemieh.config.capabilities.ManifestBootstrapState
import kotlinx.coroutines.MainScope
import kotlinx.coroutines.promise
import org.koin.mp.KoinPlatform
import kotlin.js.ExperimentalJsExport
import kotlin.js.JsExport
import kotlin.js.Promise

// Included only by browser-fixture.init.gradle. Exercise revalidation without destroying the live document.
@OptIn(ExperimentalJsExport::class)
@JsExport
fun revalidateManifestForQa(): Promise<String> = MainScope().promise {
    val koin = KoinPlatform.getKoin()
    val state = koin.get<FeatureManifestBootstrapCoordinator>().retry()
    koin.get<EffectiveFeatureStore>().update(state)
    when (state) {
        is ManifestBootstrapState.Ready -> "READY:${state.source.name}"
        is ManifestBootstrapState.Error -> "ERROR:${state.source.name}"
        ManifestBootstrapState.Loading -> "LOADING"
    }
}
