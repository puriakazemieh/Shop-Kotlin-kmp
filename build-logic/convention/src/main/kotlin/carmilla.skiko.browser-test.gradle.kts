import org.gradle.api.artifacts.component.ModuleComponentIdentifier
import org.gradle.language.jvm.tasks.ProcessResources

val browserTestClasspath = configurations.named("jsTestRuntimeClasspath")
val skikoRuntimeDependency =
    browserTestClasspath.map { classpath ->
        val skiko =
            classpath.incoming.resolutionResult.allComponents
                .mapNotNull { it.id as? ModuleComponentIdentifier }
                .single { it.group == "org.jetbrains.skiko" && it.module == "skiko-js" }
        dependencies.create("org.jetbrains.skiko:skiko-js-wasm-runtime:${skiko.version}")
    }

val skikoBrowserTestRuntime by configurations.creating {
    isCanBeConsumed = false
    isTransitive = false
    defaultDependencies { addLater(skikoRuntimeDependency) }
}

// Kotlin/JS puts test resources next to the test entry point that imports skiko.mjs.
tasks.named<ProcessResources>("jsTestProcessResources") {
    from(skikoBrowserTestRuntime.elements.map { files -> files.map { zipTree(it.asFile) } }) {
        include("skiko.mjs", "skiko.wasm")
    }
}
