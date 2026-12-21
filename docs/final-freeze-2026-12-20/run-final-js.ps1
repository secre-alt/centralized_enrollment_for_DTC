$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '../..')
if (Test-Path bootstrap/cache/config.php) { throw 'JavaScript metadata helpers require uncached testing configuration.' }
[xml]$configuration = Get-Content phpunit.xml -Raw
foreach ($entry in $configuration.phpunit.php.env) {
    [Environment]::SetEnvironmentVariable($entry.name, $entry.value, 'Process')
}
if ($env:DB_DATABASE -ne 'dtc_testing' -or $env:APP_ENV -ne 'testing') { throw 'Metadata helpers require dtc_testing.' }
$cases = @(& rg --files tests/js tests/JavaScript -g '*.test.cjs' -g '*.test.js')
if ($LASTEXITCODE -ne 0 -or $cases.Count -eq 0) { throw 'Could not discover the JavaScript test files.' }
$arguments = @('--test', '--test-reporter=tap') + $cases
$start = [DateTimeOffset]::UtcNow.ToString('o')
$ErrorActionPreference = 'Continue'
& node @arguments *> "$PSScriptRoot/logs/javascript-final.tap"
$code = $LASTEXITCODE
$ErrorActionPreference = 'Stop'
Set-Content "$PSScriptRoot/logs/javascript-final.exit" $code
@{started_utc=$start; finished_utc=[DateTimeOffset]::UtcNow.ToString('o'); exit_code=$code; arguments=$arguments; database='dtc_testing'} |
    ConvertTo-Json -Depth 4 | Set-Content "$PSScriptRoot/logs/javascript-final.run.json"
Get-Content "$PSScriptRoot/logs/javascript-final.tap" -Tail 16
exit $code
