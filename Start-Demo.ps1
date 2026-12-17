[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [ValidateSet('Server', 'Worker')]
    [string] $Mode,

    [switch] $CheckOnly,

    [string] $PhpPath = 'C:\xampp\php\php.exe'
)

$ErrorActionPreference = 'Stop'
$previousLocation = Get-Location
$demoEnvironment = @{
    DEFENSE_DEMO = '1'
    DB_CONNECTION = 'mysql'
    DB_DATABASE = 'senyumin_defense_demo'
    DB_URL = 'null'
    APP_URL = 'http://127.0.0.1:8001'
    MIDTRANS_IS_PRODUCTION = 'false'
    SESSION_DRIVER = 'database'
    SESSION_COOKIE = 'senyumin_defense_demo_session'
    CACHE_STORE = 'database'
    CACHE_PREFIX = 'senyumin_defense_demo_'
}
$previousEnvironment = @{}
$demoFailure = 'Demo gagal dijalankan; keluaran mentah disembunyikan. Periksa konfigurasi dan log secara privat.'
$workerMutex = $null
$workerMutexAcquired = $false

function Stop-Demo([string] $Message) {
    $script:demoFailure = $Message
    throw 'demo_stopped'
}

try {
    Set-Location -LiteralPath $PSScriptRoot
    if (!(Test-Path -LiteralPath 'artisan' -PathType Leaf) -or !(Test-Path -LiteralPath 'composer.json' -PathType Leaf)) {
        Stop-Demo 'Launcher harus berada di root Laravel B yang berisi artisan dan composer.json.'
    }
    if (!(Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
        Stop-Demo 'PHP XAMPP tidak ditemukan. Tentukan lokasi dengan -PhpPath.'
    }
    foreach ($name in $demoEnvironment.Keys) {
        $previousEnvironment[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
        [Environment]::SetEnvironmentVariable($name, $demoEnvironment[$name], 'Process')
    }

    # Bootstrap errors are captured, never echoed with dotenv or connection details.
    $preflight = @'
<?php
ini_set('display_errors', '0');
ini_set('log_errors', '0');
ob_start();
try {
    require getcwd().'/vendor/autoload.php';
    if (is_file(getcwd().'/.env')) {
        Dotenv\Dotenv::parse(file_get_contents(getcwd().'/.env'));
    }
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $connection = Illuminate\Support\Facades\DB::connection();
    $driver = $connection->getDriverName();
    $checks = [
        'root' => realpath(base_path()) === realpath(getcwd()),
        'database_config' => $driver === 'mysql'
            && $connection->getDatabaseName() === 'senyumin_defense_demo'
            && in_array($connection->getConfig('host'), ['127.0.0.1', 'localhost'], true),
        'app_url' => config('app.url') === 'http://127.0.0.1:8001',
        'sandbox' => config('midtrans.is_production') === false,
        'session' => config('session.driver') === 'database' && config('session.cookie') === 'senyumin_defense_demo_session',
        'cache' => config('cache.default') === 'database' && config('cache.prefix') === 'senyumin_defense_demo_',
        'queue' => config('queue.connections.reservation_mail.driver') === 'database'
            && config('queue.connections.reservation_mail.connection') === null
            && config('queue.connections.reservation_mail.table') === 'jobs'
            && config('queue.connections.reservation_mail.queue') === 'reservation-mail',
        'mail' => config('reservation_mail.enabled') === true && config('mail.default') === 'smtp'
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false,
        'sandbox_allowlist' => count(config('reservation_mail.sandbox_recipients', [])) > 0
            && collect(config('reservation_mail.sandbox_recipients', []))
                ->every(fn ($address) => filter_var($address, FILTER_VALIDATE_EMAIL) !== false),
    ];
    try {
        app(App\Support\MidtransGateway::class)->assertConfigured();
        $checks['midtrans_config'] = true;
    } catch (Throwable) {
        $checks['midtrans_config'] = false;
    }
    if (! in_array(false, $checks, true)) {
        $checks['database_actual'] = $connection->getPdo()->query('SELECT DATABASE()')->fetchColumn() === 'senyumin_defense_demo'
            && $connection->getReadPdo()->query('SELECT DATABASE()')->fetchColumn() === 'senyumin_defense_demo';
        if ($checks['database_actual']) {
            $checks['tables'] = collect(['reservations', 'payment_attempts', 'reservation_tickets',
                'reservation_emails', 'reservation_recoveries', 'recovery_reservations',
                'jobs', 'failed_jobs', 'sessions', 'cache', 'cache_locks'])
                ->every(fn ($table) => $connection->getSchemaBuilder()->hasTable($table));
        }
    }
    ob_end_clean();
    echo json_encode(['ok' => ! in_array(false, $checks, true), 'failed' => array_keys(array_filter($checks, fn ($passed) => ! $passed))]);
} catch (Throwable) {
    ob_end_clean();
    echo json_encode(['ok' => false, 'failed' => ['bootstrap_or_database']]);
}
'@
    $preflightOutput = @($preflight | & $PhpPath -d display_errors=0 -d log_errors=0 2>&1)
    if ($LASTEXITCODE -ne 0) {
        Stop-Demo 'Preflight PHP gagal; detail sensitif disembunyikan. Periksa PHP dan konfigurasi lokal.'
    }
    try {
        $readiness = ($preflightOutput -join "`n") | ConvertFrom-Json
    } catch {
        Stop-Demo 'Preflight tidak menghasilkan respons yang valid; keluaran mentah disembunyikan.'
    }
    if (!$readiness.ok) {
        $safeChecks = @('root', 'database_config', 'app_url', 'sandbox', 'session', 'cache', 'queue',
            'mail', 'sandbox_allowlist', 'midtrans_config', 'database_actual', 'tables', 'bootstrap_or_database')
        $failedChecks = @($readiness.failed | Where-Object { $_ -in $safeChecks }) -join ', '
        Stop-Demo ('Demo tidak dijalankan. Pemeriksaan gagal: ' + $failedChecks +
            '. Periksa konfigurasi/cache atau tabel yang diperlukan; script tidak menjalankan migrasi.')
    }
    Write-Host 'Preflight OK: senyumin_defense_demo (koneksi efektif), Sandbox, konfigurasi SMTP, dan antrean reservasi.'
    if ($Mode -eq 'Server') {
        $portCheck = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 8001)
        try {
            $portCheck.ExclusiveAddressUse = $true
            $portCheck.Start()
        } catch {
            Stop-Demo 'Port 8001 sedang dipakai atau tidak dapat dibuka. Gunakan server yang ada atau hentikan sendiri terminal server lama; tidak ada proses yang dimatikan.'
        } finally {
            $portCheck.Stop()
        }
    }
    if ($Mode -eq 'Worker') {
        $workerMutex = [System.Threading.Mutex]::new($false, 'Local\GrandSenyumBDemoReservationMailWorker')
        try {
            $workerMutexAcquired = $workerMutex.WaitOne(0)
        } catch [System.Threading.AbandonedMutexException] {
            $workerMutexAcquired = $true
        }
        if (!$workerMutexAcquired) {
            Stop-Demo 'Worker demo B sudah berjalan. Gunakan terminal worker yang ada; proses kedua tidak dijalankan.'
        }
    }

    if ($CheckOnly) {
        Write-Host ('Mode ' + $Mode + ': pemeriksaan saja; server, dispatcher, dan worker tidak dijalankan.')
        return
    }

    if ($Mode -eq 'Server') {
        Write-Host 'Menjalankan demo http://127.0.0.1:8001. Biarkan terminal terbuka; Ctrl+C untuk berhenti.'
        Write-Host 'Log request terminal disembunyikan agar tautan pemulihan tidak tercetak.'
        & $PhpPath artisan serve --host=127.0.0.1 --port=8001 --tries=1 --no-reload --no-interaction --silent 2>&1 | Out-Null
    } else {
        Write-Host 'Mengantrekan outbox pending/blocked melalui dispatcher yang sudah ada.'
        & $PhpPath artisan app:dispatch-reservation-mail --no-interaction --silent 2>&1 | Out-Null
        if ($LASTEXITCODE -ne 0) {
            Stop-Demo 'Dispatcher gagal; worker tidak dijalankan. Periksa log aplikasi secara privat.'
        }
        Write-Host 'Menjalankan reservation_mail / reservation-mail. Biarkan terminal terbuka; Ctrl+C untuk berhenti.'
        & $PhpPath artisan queue:work reservation_mail --queue=reservation-mail --sleep=1 --tries=4 --timeout=45 --no-interaction --silent 2>&1 | Out-Null
    }
    if ($LASTEXITCODE -ne 0) {
        Stop-Demo 'Proses demo berhenti dengan error. Periksa terminal/config dan log aplikasi secara privat.'
    }
} catch {
    Write-Error $demoFailure -ErrorAction Continue
    exit 1
} finally {
    if ($workerMutexAcquired) {
        $workerMutex.ReleaseMutex()
    }
    if ($workerMutex) {
        $workerMutex.Dispose()
    }
    foreach ($name in $previousEnvironment.Keys) {
        [Environment]::SetEnvironmentVariable($name, $previousEnvironment[$name], 'Process')
    }
    Set-Location -LiteralPath $previousLocation.Path
}
