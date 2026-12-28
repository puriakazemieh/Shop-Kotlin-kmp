param([Parameter(Mandatory)][string]$Directory)

$ErrorActionPreference = 'Stop'
$root = (Get-Location).Path
$allowed = Join-Path $root '.artifacts/P08-PWA-CODE-003C'
$target = (Resolve-Path -LiteralPath $Directory).Path
if (!$target.StartsWith($allowed + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase)) {
    throw 'The build directory must be inside the disposable 003C fixture.'
}

$argsForGradle = @('--offline', '--max-workers=2', '--console=plain',
    '-Pkotlin.compiler.execution.strategy=in-process', '-Pkotlin.incremental.js.ir=false',
    "-PcarmillaWebBuildSpecFile=$target/spec.json", "-PcarmillaManifestTrustFile=$target/trust.json",
    ':composeApp:jsBrowserDevelopmentWebpack')
& .\gradlew.bat @argsForGradle *> "$target/gradle.log"
if ($LASTEXITCODE) { Get-Content -LiteralPath "$target/gradle.log" -Tail 20; exit $LASTEXITCODE }

$bundle = Join-Path $target 'pwa'
New-Item -Type Directory -Path $bundle -Force | Out-Null
Copy-Item 'composeApp/build/processedResources/js/main/*' $bundle -Recurse -Force
Copy-Item 'composeApp/build/kotlin-webpack/js/developmentExecutable/*' $bundle -Recurse -Force
