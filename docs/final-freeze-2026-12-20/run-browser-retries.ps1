$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '../..')
if (Test-Path bootstrap/cache/config.php) { throw 'Cached application configuration is unsafe for qualification.' }
[xml]$configuration = Get-Content phpunit.xml -Raw
foreach ($entry in $configuration.phpunit.php.env) {
    [Environment]::SetEnvironmentVariable($entry.name, $entry.value, 'Process')
}
if ($env:DB_DATABASE -ne 'dtc_testing' -or $env:APP_ENV -ne 'testing') { throw 'Tests require dtc_testing.' }
$gates = @(
    @{Name='browser-refund-retry'; Args=@('--filter', 'refund', 'tests/browser/AdmissionEnrollmentBrowserTest.php')},
    @{Name='browser-confirmations-retry'; Args=@('--filter', 'confirmations', 'tests/browser/AdmissionEnrollmentBrowserTest.php')}
)
Add-Type -TypeDefinition 'using System.Runtime.InteropServices; public static class DtcFreezePower { [DllImport("kernel32.dll", SetLastError=true)] public static extern uint SetThreadExecutionState(uint flags); }'
if ([DtcFreezePower]::SetThreadExecutionState([uint32]2147483649) -eq 0) { throw 'Could not request temporary system wakefulness.' }
try {
foreach ($gate in $gates) {
    $name = $gate.Name
    $start = [DateTimeOffset]::UtcNow.ToString('o')
    Write-Output "Starting $name at $start"
    $arguments = @('vendor/phpunit/phpunit/phpunit', '--configuration', 'phpunit.xml', '--no-coverage', '--do-not-cache-result', '--colors=never', '--fail-on-all-issues', '--fail-on-skipped', '--fail-on-incomplete', '--log-junit', "$PSScriptRoot/logs/$name.xml", '--log-events-text', "$PSScriptRoot/logs/$name.events.txt") + $gate.Args
    # Preserve native test failures without allowing the shell to hide their results.
    $ErrorActionPreference = 'Continue'
    & php @arguments *> "$PSScriptRoot/logs/$name.log"
    $code = $LASTEXITCODE
    $ErrorActionPreference = 'Stop'
    $resumeEvents = @(Get-WinEvent -FilterHashtable @{LogName='System'; ProviderName='Microsoft-Windows-Power-Troubleshooter'; StartTime=([DateTimeOffset]::Parse($start).LocalDateTime)} -ErrorAction SilentlyContinue)
    if ($resumeEvents.Count -gt 0) { $code = 125 }
    Set-Content "$PSScriptRoot/logs/$name.exit" $code
    @{name=$name; started_utc=$start; finished_utc=[DateTimeOffset]::UtcNow.ToString('o'); exit_code=$code; resume_events=$resumeEvents.Count; temporary_awake_request=$true; arguments=$arguments} |
        ConvertTo-Json -Depth 4 | Set-Content "$PSScriptRoot/logs/$name.run.json"
    Get-Content "$PSScriptRoot/logs/$name.log" -Tail 8
    if ($code -ne 0) {
        Write-Output "Stopped qualification after $name failed; preserve and investigate before repeating."
    }
}
} finally {
    [void][DtcFreezePower]::SetThreadExecutionState([uint32]2147483648)
}
exit $code
