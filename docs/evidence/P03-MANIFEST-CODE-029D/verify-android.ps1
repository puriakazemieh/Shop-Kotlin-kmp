param(
    [Parameter(Mandatory)] [string] $Adb,
    [Parameter(Mandatory)] [string] $Serial,
    [Parameter(Mandatory)] [string] $Apk,
    [Parameter(Mandatory)] [string] $FixtureDirectory
)

$ErrorActionPreference = 'Stop'
$package = 'com.kazemieh.shop.qa029d'
$safeMessage = 'پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.'
$uiDump = '/sdcard/carmilla-029d-window.xml'

function Invoke-Device {
    $result = & $Adb -s $Serial @args
    if ($LASTEXITCODE -ne 0) { throw "adb exited with $LASTEXITCODE" }
    $result
}

$api = (Invoke-Device shell getprop ro.build.version.sdk).Trim()
if ((Invoke-Device shell getprop sys.boot_completed).Trim() -ne '1') { throw 'Android has not finished booting.' }
Write-Output "Android API $api"
Invoke-Device shell getprop ro.product.cpu.abi
Invoke-Device shell getprop ro.build.fingerprint
Get-FileHash -LiteralPath $Apk -Algorithm SHA256
Invoke-Device install -r $Apk
Invoke-Device reverse tcp:18731 tcp:18731
Invoke-Device shell input keyevent 82

try {
    foreach ($scenario in @('valid', 'unsigned', 'invalid')) {
        $httpLog = Join-Path $FixtureDirectory 'http.log'
        $mode = Join-Path $FixtureDirectory 'mode.txt'
        $before = @(Get-Content -LiteralPath $httpLog).Count
        Set-Content -LiteralPath $mode -Value $scenario -Encoding ascii
        Invoke-Device shell am force-stop $package
        Invoke-Device shell am start -W -n "$package/com.kazemieh.shop.MainActivity"

        $output = Join-Path $FixtureDirectory "android-$api-$scenario-ui.xml"
        $passed = $false
        for ($attempt=0; $attempt -lt 12; $attempt++) {
            if (@(Get-Content -LiteralPath $httpLog).Count -gt $before) {
                try {
                    Invoke-Device shell uiautomator dump $uiDump | Out-Null
                    Invoke-Device pull $uiDump $output | Out-Null
                    $snapshot = [xml](Get-Content -LiteralPath $output -Raw -Encoding utf8)
                    $texts = @($snapshot.SelectNodes("//node[@package='$package']") | ForEach-Object { $_.text })
                    $hasSafeMessage = $texts -contains $safeMessage
                    if (($texts | Where-Object { $_ }) -and ($hasSafeMessage -eq ($scenario -ne 'valid'))) {
                        $passed = $true
                        break
                    }
                } catch {
                    if ($attempt -eq 11) { throw }
                }
            }
            Start-Sleep -Seconds 2
        }
        if (!$passed) { throw "Android API $api did not show the expected state for $scenario." }
        $http = Get-Content -LiteralPath $httpLog | Select-Object -Skip $before -First 1 | ConvertFrom-Json
        if ($http.mode -ne $scenario -or $http.status -ne 200 -or $http.fixtureSignatureValid -ne ($scenario -eq 'valid')) {
            throw "Unexpected fixture HTTP result for $scenario."
        }
        Write-Output "PASS $scenario HTTP=$($http.status) safe-mode=$hasSafeMessage"
    }
} finally {
    Invoke-Device shell am force-stop $package
    Invoke-Device reverse --remove tcp:18731
}
