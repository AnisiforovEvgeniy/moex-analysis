#requires -Version 5.1

$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $false

$backend = Join-Path $PSScriptRoot 'backend'
$frontend = Join-Path $PSScriptRoot 'frontend'
$logDirectory = Join-Path $backend 'storage\logs'
$database = 'moex-analysis-db-local'
$apiUrl = 'http://127.0.0.1:8000'
$sitePort = 15173
$siteUrl = "http://127.0.0.1:$sitePort"
$dividendsPath = '/api/v1/dividends/matrix?per_page=1'

function Test-HttpEndpoint {
    param([string]$Url)

    try {
        $response = Invoke-WebRequest -Uri $Url -UseBasicParsing -TimeoutSec 2 -Headers @{ Accept = 'application/json' }
        return $response.StatusCode -eq 200
    } catch {
        return $false
    }
}

function Wait-DevServer {
    param(
        [string]$Name,
        [string]$Url,
        [System.Diagnostics.Process]$Process,
        [string]$LogPrefix,
        [int]$TimeoutSeconds
    )

    $deadline = (Get-Date).AddSeconds($TimeoutSeconds)
    while ((Get-Date) -lt $deadline -and !$Process.HasExited) {
        if (Test-HttpEndpoint $Url) { return }
        Start-Sleep -Seconds 1
    }

    throw "$Name не ответил по адресу $Url. Журналы: $LogPrefix.out.log и $LogPrefix.err.log."
}

function Start-DevServer {
    param(
        [string]$Executable,
        [string[]]$Arguments,
        [string]$Directory,
        [string]$LogPrefix
    )

    Start-Process -FilePath $Executable -ArgumentList $Arguments -WorkingDirectory $Directory -WindowStyle Hidden `
        -RedirectStandardOutput "$LogPrefix.out.log" -RedirectStandardError "$LogPrefix.err.log" -PassThru
}

$docker = (Get-Command docker.exe -ErrorAction Stop).Source
$php = (Get-Command php.exe -ErrorAction Stop).Source
[void](Get-Command npm.cmd -ErrorAction Stop)

if (!(Test-Path -LiteralPath (Join-Path $backend 'vendor\autoload.php'))) {
    throw 'Установи зависимости Laravel командой composer install в папке backend.'
}
if (!(Test-Path -LiteralPath (Join-Path $backend '.env'))) {
    throw 'Настрой backend\.env по существующей инструкции в backend\README.md.'
}
if (!(Test-Path -LiteralPath (Join-Path $frontend 'node_modules\.bin\vite.cmd'))) {
    throw 'Установи зависимости Vite командой npm ci в папке frontend.'
}

Write-Host 'Запускаю PostgreSQL…'
& $docker version --format '{{.Server.Version}}' 2>$null | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Host 'Запускаю Docker Desktop…'
    & $docker desktop start --timeout 120
    if ($LASTEXITCODE -ne 0) { throw 'Docker Desktop не запустился.' }
}

& $docker start $database | Out-Null
if ($LASTEXITCODE -ne 0) { throw "Не удалось запустить контейнер $database." }

$ready = $false
for ($attempt = 0; $attempt -lt 45; $attempt++) {
    & $docker exec $database pg_isready -q
    if ($LASTEXITCODE -eq 0) {
        $ready = $true
        break
    }
    Start-Sleep -Seconds 1
}
if (!$ready) { throw "PostgreSQL в контейнере $database не ответил." }

[void][IO.Directory]::CreateDirectory($logDirectory)
Write-Host 'Применяю миграции Laravel…'
& $php (Join-Path $backend 'artisan') migrate --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Не удалось применить миграции Laravel.' }

$started = @()
try {
    if (Test-HttpEndpoint ($apiUrl + $dividendsPath)) {
        Write-Host 'Laravel уже работает.'
    } else {
        if (Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue) {
            throw 'Порт 8000 занят, но API дивидендов не отвечает. Проверь текущий сервер Laravel.'
        }
        Write-Host 'Запускаю Laravel…'
        $laravelLog = Join-Path $logDirectory 'start-laravel'
        $laravel = Start-DevServer $php @('artisan', 'serve', '--host=127.0.0.1', '--port=8000', '--tries=1', '--no-interaction') $backend $laravelLog
        $started += $laravel
        Wait-DevServer 'Laravel' "$apiUrl/up" $laravel $laravelLog 900
        if (!(Test-HttpEndpoint ($apiUrl + $dividendsPath))) {
            throw 'Laravel запустился, но API дивидендов не отвечает. Проверь подключение к базе и журнал Laravel.'
        }
    }

    if (Test-HttpEndpoint ($siteUrl + $dividendsPath)) {
        Write-Host 'Vite уже работает.'
    } else {
        if (Get-NetTCPConnection -LocalPort $sitePort -State Listen -ErrorAction SilentlyContinue) {
            throw "Порт $sitePort занят, но прокси Vite не возвращает данные дивидендов."
        }
        Write-Host 'Запускаю Vite…'
        $viteLog = Join-Path $logDirectory 'start-vite'
        $vite = Start-DevServer $env:ComSpec @('/D', '/C', "npm.cmd run dev -- --host 127.0.0.1 --port $sitePort --strictPort") $frontend $viteLog
        $started += $vite
        Wait-DevServer 'Vite' ($siteUrl + $dividendsPath) $vite $viteLog 60
    }

    Write-Host "Готово. Открой $siteUrl/dividends"
    if ($started.Count -gt 0) {
        Write-Host "Журналы: $logDirectory"
        Write-Host 'Чтобы остановить запущенные этим скриптом серверы, нажми Ctrl+C.'
        while ($true) {
            Start-Sleep -Seconds 2
            if ($started | Where-Object HasExited) {
                throw "Один из серверов завершил работу. Проверь журналы в $logDirectory."
            }
        }
    }
} finally {
    foreach ($server in $started) {
        if (!$server.HasExited) {
            taskkill.exe /PID $server.Id /T /F 2>$null | Out-Null
        }
    }
}
