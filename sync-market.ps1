#requires -Version 5.1

$ErrorActionPreference = 'Stop'
$backend = Join-Path $PSScriptRoot 'backend'
$log = Join-Path $backend 'storage\logs\moex-sync.log'
$database = 'moex-analysis-db-local'
$docker = (Get-Command docker.exe -ErrorAction Stop).Source
$php = (Get-Command php.exe -ErrorAction Stop).Source

try {
    Add-Content -LiteralPath $log -Value ("[{0:O}] MOEX sync started." -f (Get-Date)) -Encoding UTF8
    & $docker version --format '{{.Server.Version}}' 2>$null | Out-Null
    if ($LASTEXITCODE -ne 0) {
        & $docker desktop start --timeout 120
        if ($LASTEXITCODE -ne 0) { throw 'Docker Desktop could not start.' }
    }

    & $docker start $database | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "Could not start container $database." }

    $ready = $false
    for ($attempt = 0; $attempt -lt 45; $attempt++) {
        & $docker exec $database pg_isready -q 2>$null
        if ($LASTEXITCODE -eq 0) {
            $ready = $true
            break
        }
        Start-Sleep -Seconds 1
    }
    if (!$ready) { throw 'PostgreSQL did not become ready.' }

    Push-Location -LiteralPath $backend
    try {
        & $php artisan moex:sync --no-interaction --no-ansi | Add-Content -LiteralPath $log -Encoding UTF8
        $status = $LASTEXITCODE
    } finally {
        Pop-Location
    }

    Add-Content -LiteralPath $log -Value ("[{0:O}] MOEX sync finished with exit code {1}." -f (Get-Date), $status) -Encoding UTF8
    exit $status
} catch {
    Add-Content -LiteralPath $log -Value ("[{0:O}] {1}" -f (Get-Date), $_.Exception.Message) -Encoding UTF8
    throw
}
