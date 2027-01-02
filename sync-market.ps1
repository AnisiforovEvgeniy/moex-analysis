#requires -Version 5.1
param([switch]$DividendsOnly)

$ErrorActionPreference = 'Stop'
$backend = Join-Path $PSScriptRoot 'backend'
$log = Join-Path $backend 'storage\logs\moex-sync.log'
$database = 'moex-analysis-db-local'
$docker = (Get-Command docker.exe -ErrorAction Stop).Source
$php = (Get-Command php.exe -ErrorAction Stop).Source

function Write-SyncLog {
    param([string]$Message)

    Add-Content -LiteralPath $log -Value ("[{0:O}] {1}" -f (Get-Date), $Message) -Encoding UTF8
}

function Invoke-Docker {
    param([string[]]$Arguments)

    # Windows PowerShell reports redirected native stderr as an error record.
    $ErrorActionPreference = 'Continue'
    $PSNativeCommandUseErrorActionPreference = $false
    $output = & $docker @Arguments 2>&1
    [pscustomobject]@{ ExitCode = $LASTEXITCODE; Output = ($output | Out-String).Trim() }
}

function Start-MoexDatabase {
    $versionArguments = @('version', '--format', '{{.Server.Version}}')
    $version = Invoke-Docker -Arguments $versionArguments
    if ($version.ExitCode -ne 0) {
        Write-SyncLog 'Docker engine is unavailable. Starting Docker Desktop.'
        $startup = Invoke-Docker -Arguments @('desktop', 'start', '--timeout', '120')
        if ($startup.ExitCode -ne 0) {
            throw "Docker Desktop could not start: $($startup.Output)"
        }

        $deadline = (Get-Date).AddSeconds(60)
        do {
            $version = Invoke-Docker -Arguments $versionArguments
            if ($version.ExitCode -eq 0) { break }
            Start-Sleep -Seconds 2
        } while ((Get-Date) -lt $deadline)

        if ($version.ExitCode -ne 0) {
            throw "Docker engine did not become ready: $($version.Output)"
        }
    }

    $container = Invoke-Docker -Arguments @('start', $database)
    if ($container.ExitCode -ne 0) {
        throw "Could not start container ${database}: $($container.Output)"
    }

    for ($attempt = 0; $attempt -lt 45; $attempt++) {
        $health = Invoke-Docker -Arguments @('exec', $database, 'pg_isready', '-q')
        if ($health.ExitCode -eq 0) { return }
        Start-Sleep -Seconds 1
    }

    throw "PostgreSQL did not become ready in ${database}: $($health.Output)"
}

$mode = if ($DividendsOnly) { 'dividend history' } else { 'daily' }
$artisanArguments = if ($DividendsOnly) {
    @('artisan', 'moex:import', '--market', '--only=dividends', '--no-interaction', '--no-ansi')
} else {
    @('artisan', 'moex:sync', '--no-interaction', '--no-ansi')
}

try {
    Write-SyncLog "MOEX $mode sync started."
    Start-MoexDatabase

    Push-Location -LiteralPath $backend
    try {
        $status = & {
            $ErrorActionPreference = 'Continue'
            $PSNativeCommandUseErrorActionPreference = $false
            $previousEncoding = [Console]::OutputEncoding
            try {
                [Console]::OutputEncoding = [Text.UTF8Encoding]::new($false)
                & $php @artisanArguments 2>&1 | ForEach-Object {
                    Add-Content -LiteralPath $log -Value $_.ToString() -Encoding UTF8 -ErrorAction Stop
                }
                $LASTEXITCODE
            } finally {
                [Console]::OutputEncoding = $previousEncoding
            }
        }
    } finally {
        Pop-Location
    }

    Write-SyncLog "MOEX $mode sync finished with exit code $status."
    exit $status
} catch {
    Write-SyncLog "MOEX $mode sync failed: $($_.Exception.Message)"
    throw
}
