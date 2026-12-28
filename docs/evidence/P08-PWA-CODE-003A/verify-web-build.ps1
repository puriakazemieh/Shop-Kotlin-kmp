$ErrorActionPreference = 'Stop'
$qa = Join-Path (Get-Location).Path '.artifacts/P08-PWA-CODE-003A'
$generated = 'composeApp/build/generated/webBuildConfig'
$configPath = "$generated/resources/app-config.json"
$sourcePath = "$generated/kotlin/com/kazemieh/shop/BundledWebBuildConfig.kt"
New-Item -ItemType Directory -Path $qa -Force | Out-Null

function New-Spec([string]$Kind, [string]$Tenant, [string]$Origin) {
    $manifestPath = if ($Kind -eq 'WORDPRESS') { '/wp-json/carmilla/v1/client-manifest' } else { '/api/v1/manifest' }
    $apiRoot = if ($Kind -eq 'WORDPRESS') { "$Origin/wp-json/carmilla/v1/" } else { "$Origin/api/v1/" }
    return [ordered]@{
        schemaVersion = 1
        environment = 'release'
        platform = 'PWA'
        sku = 'carmila'
        tenantId = $Tenant
        backend = [ordered]@{
            kind = $Kind
            apiRoot = $apiRoot
            assetRoot = $Origin
            allowedAuthHosts = @(([uri]$Origin).Host)
            manifestPath = $manifestPath
        }
        features = @('content.blog', 'commerce.core')
    }
}

function Invoke-Spec([string]$Name, $Spec, [string]$ExpectedError = '', [string[]]$ExtraTasks = @()) {
    $inputPath = ".artifacts/P08-PWA-CODE-003A/$Name.json"
    $Spec | ConvertTo-Json -Depth 8 | Set-Content -Encoding utf8 $inputPath
    $argsForGradle = @('--offline', '--max-workers=2', '--console=plain',
        "-PcarmillaWebBuildSpecFile=$inputPath", ':composeApp:generateWebBuildConfig') + $ExtraTasks
    & .\gradlew.bat @argsForGradle *> "$qa/$Name.gradle.log"
    $result = $LASTEXITCODE
    if ($ExpectedError) {
        if ($result -eq 0 -or !(Select-String -Path "$qa/$Name.gradle.log" -Pattern $ExpectedError -SimpleMatch -Quiet)) {
            throw "$Name did not fail with the expected validation message."
        }
        return [ordered]@{ case = $Name; exitCode = $result; rejected = $true; message = $ExpectedError }
    }
    if ($result -ne 0) { throw "$Name did not build. Read $qa/$Name.gradle.log" }
    $raw = (Get-Content $configPath -Raw).TrimEnd("`r", "`n")
    $embedded = ((Get-Content $sourcePath -Raw) -split 'String\? = ', 2)[1].Trim() | ConvertFrom-Json
    $config = $raw | ConvertFrom-Json
    if ($raw -cne $embedded -or $config.sku -cne 'carmila' -or $config.branding.id -cne 'carmila' -or
        $config.tenantId -cne $Spec.tenantId -or $config.backend.kind -cne $Spec.backend.kind -or
        $config.backend.apiRoot -cne $Spec.backend.apiRoot -or ($config.features -join ',') -cne 'commerce.core,content.blog') {
        throw "$Name did not preserve the selected standalone Web identity."
    }
    Copy-Item -LiteralPath $configPath -Destination "$qa/$Name.generated.json"
    return [ordered]@{ case = $Name; exitCode = $result; sha256 = (Get-FileHash $configPath).Hash.ToLowerInvariant();
        tenant = $config.tenantId; brand = $config.branding.id; backend = $config.backend.kind; compiledConfigMatches = $true }
}

$results = @()
$results += Invoke-Spec 'wordpress-release' (New-Spec 'WORDPRESS' 'tenant-wp' 'https://wp.example.test') '' @(':composeApp:compileKotlinJs')
$results += Invoke-Spec 'spring-release' (New-Spec 'SPRING' 'tenant-spring' 'https://spring.example.test')
$fixture = New-Spec 'WORDPRESS' 'fixture-wp' 'http://127.0.0.1:8181'
$fixture.environment = 'fixture'
$results += Invoke-Spec 'explicit-fixture' $fixture
$unsupported = New-Spec 'OTHER' 'tenant-bad' 'https://wp.example.test'
$results += Invoke-Spec 'unknown-backend' $unsupported 'Unsupported Web backend kind.'
$insecure = New-Spec 'WORDPRESS' 'tenant-bad' 'http://wp.example.test'
$results += Invoke-Spec 'insecure-release' $insecure 'Invalid Web apiRoot.'
$missingApiHost = New-Spec 'WORDPRESS' 'tenant-bad' 'https://wp.example.test'
$missingApiHost.backend.allowedAuthHosts = @('other.example.test')
$results += Invoke-Spec 'missing-api-host' $missingApiHost 'Web auth hosts must be explicit, distinct, and include the API hostname.'
$uncompiled = New-Spec 'WORDPRESS' 'tenant-bad' 'https://wp.example.test'
$uncompiled.features += 'clinic.booking'
$results += Invoke-Spec 'feature-outside-ceiling' $uncompiled 'Web BuildSpec features must be unique and within the catalog ceiling.'

& .\gradlew.bat --offline --max-workers=2 --console=plain :composeApp:generateWebBuildConfig *> "$qa/no-spec.gradle.log"
if ($LASTEXITCODE -ne 0 -or (Test-Path $configPath) -or (Get-Content $sourcePath -Raw) -notmatch 'String\? = null') {
    throw 'Default development build must not retain an explicit tenant configuration.'
}
$results += [ordered]@{ case = 'no-spec-after-explicit'; exitCode = 0; configAbsent = $true }
$results | ConvertTo-Json -Depth 8
