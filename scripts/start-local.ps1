[CmdletBinding()]
param(
    [ValidateRange(1024, 65535)]
    [int] $Port = 8000,
    [string] $AdminCredentialPath,
    [switch] $Check
)

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
if (-not $env:LOCALAPPDATA) { throw 'Se requiere LOCALAPPDATA para cargar los secretos privados.' }
$privateDir = Join-Path $env:LOCALAPPDATA 'exam-omr-docker'
$keyDir = Join-Path $privateDir 'laravel'
$keyPath = Join-Path $keyDir 'app-key'
$passwordPath = Join-Path $privateDir 'runtime-password'
$localAdminPath = Join-Path $keyDir 'teacher-admin-password'
if (Test-Path -LiteralPath $localAdminPath -PathType Leaf) {
    throw 'Inicia Laravel web desde la cuenta Windows dedicada, sin la credencial docente administrativa.'
}
if ($AdminCredentialPath) {
    try {
        $probe = [IO.File]::OpenRead($AdminCredentialPath)
        $probe.Dispose()
        throw 'La cuenta web puede leer el archivo administrativo. Corrige sus permisos antes de iniciar.'
    } catch [UnauthorizedAccessException] {
        # The requested credential is inaccessible from this Windows identity.
    }
}
$cachePath = Join-Path $project 'bootstrap/cache/config.php'
if ($env:APP_CONFIG_CACHE) {
    $cachePath = [IO.Path]::GetFullPath($env:APP_CONFIG_CACHE, $project)
}
if ((Test-Path -LiteralPath $cachePath) -or (Test-Path -LiteralPath (Join-Path $project 'bootstrap/cache/config.php'))) {
    throw 'Existe una caché de configuración de Laravel. Retírala con php artisan config:clear en el entorno local antes de iniciar.'
}
if (-not (Test-Path -LiteralPath $passwordPath -PathType Leaf)) {
    throw 'Falta el archivo privado de la contraseña del runtime PostgreSQL.'
}
if ($AdminCredentialPath -and -not (Test-Path -LiteralPath $keyPath -PathType Leaf)) {
    throw 'Provisiona la clave Laravel existente en esta cuenta antes de iniciar el modo web aislado.'
}

$null = New-Item -ItemType Directory -Path $keyDir -Force
foreach ($path in @($privateDir, $keyDir, $keyPath)) {
    if ((Test-Path -LiteralPath $path) -and ((Get-Item -LiteralPath $path -Force).Attributes -band [IO.FileAttributes]::ReparsePoint)) {
        throw 'No se admiten enlaces ni puntos de reanálisis para la clave de Laravel.'
    }
}

$owner = [Security.Principal.WindowsIdentity]::GetCurrent().User
$system = [Security.Principal.SecurityIdentifier]::new('S-1-5-18')
$directoryAcl = [Security.AccessControl.DirectorySecurity]::new()
$directoryAcl.SetOwner($owner)
$directoryAcl.SetAccessRuleProtection($true, $false)
foreach ($identity in @($owner, $system)) {
    $directoryAcl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new(
        $identity, 'FullControl', 'ContainerInherit, ObjectInherit', 'None', 'Allow'))
}
[IO.FileSystemAclExtensions]::SetAccessControl([IO.DirectoryInfo]::new($keyDir), $directoryAcl)

if (-not (Test-Path -LiteralPath $keyPath)) {
    $random = New-Object byte[] 32
    $generator = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $generator.GetBytes($random) } finally { $generator.Dispose() }
    $newKey = 'base64:' + [Convert]::ToBase64String($random)

    # CreateNew guarantees an existing persistent key is never overwritten.
    $stream = [IO.File]::Open($keyPath, [IO.FileMode]::CreateNew, [IO.FileAccess]::Write, [IO.FileShare]::None)
    try {
        $encoded = [Text.Encoding]::ASCII.GetBytes($newKey)
        $stream.Write($encoded, 0, $encoded.Length)
    } finally { $stream.Dispose() }
}

$fileAcl = [Security.AccessControl.FileSecurity]::new()
$fileAcl.SetOwner($owner)
$fileAcl.SetAccessRuleProtection($true, $false)
foreach ($identity in @($owner, $system)) {
    $fileAcl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new($identity, 'FullControl', 'Allow'))
}
[IO.FileSystemAclExtensions]::SetAccessControl([IO.FileInfo]::new($keyPath), $fileAcl)

$key = [IO.File]::ReadAllText($keyPath).Trim()
if ($key -cnotmatch '^base64:[A-Za-z0-9+/]{43}=$' -or [Convert]::FromBase64String($key.Substring(7)).Length -ne 32) {
    throw 'La clave persistente tiene un formato inválido. Recupera la copia correcta antes de iniciar.'
}
$password = [IO.File]::ReadAllText($passwordPath).Trim()
if (-not $password) { throw 'La contraseña privada del runtime PostgreSQL está vacía.' }

$storagePath = Join-Path $keyDir 'web-storage'
$webCachePath = Join-Path $storagePath 'bootstrap-cache'
foreach ($path in @('app/private', 'app/public', 'framework/cache/data', 'framework/sessions',
        'framework/testing', 'framework/views', 'logs', 'bootstrap-cache')) {
    $null = New-Item -ItemType Directory -Path (Join-Path $storagePath $path) -Force
}
if (Test-Path -LiteralPath (Join-Path $webCachePath 'config.php')) {
    throw 'Existe una caché privada de configuración web. Retírala antes de iniciar.'
}

$settings = @{
    OMR_TEACHER_ADMIN_PASSWORD = $null
    DB_MIGRATION_PASSWORD = $null
    LARAVEL_STORAGE_PATH = $storagePath
    APP_CONFIG_CACHE = Join-Path $webCachePath 'config.php'
    APP_PACKAGES_CACHE = Join-Path $webCachePath 'packages.php'
    APP_SERVICES_CACHE = Join-Path $webCachePath 'services.php'
    APP_EVENTS_CACHE = Join-Path $webCachePath 'events.php'
    APP_ROUTES_CACHE = Join-Path $webCachePath 'routes.php'
    APP_KEY = $key
    DB_CONNECTION = 'pgsql'
    DB_HOST = '127.0.0.1'
    DB_PORT = '5432'
    DB_DATABASE = 'exam_omr'
    DB_USERNAME = 'exam_omr_runtime'
    DB_URL = ''
    DB_PASSWORD = $password
}
$previous = @{}
Push-Location -LiteralPath $project
try {
    foreach ($name in $settings.Keys) {
        $previous[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
        if ($null -eq $settings[$name]) {
            Remove-Item -LiteralPath "Env:$name" -ErrorAction SilentlyContinue
        } else {
            [Environment]::SetEnvironmentVariable($name, $settings[$name], 'Process')
        }
    }
    if ($Check) {
        @'
<?php
try {
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $key = config('app.key');
    $configured = is_string($key) && hash_equals((string) getenv('APP_KEY'), $key);
    $adminAbsent = getenv('OMR_TEACHER_ADMIN_PASSWORD') === false;
    $db = app('db')->connection()->selectOne('select current_database() as database, current_user as role');
    echo json_encode(['key_loaded' => $configured, 'config_cached' => $app->configurationIsCached(), 'database' => $db, 'admin_secret_absent' => $adminAbsent]), PHP_EOL;
    exit($configured && $adminAbsent && ! $app->configurationIsCached() && $db->database === 'exam_omr' && $db->role === 'exam_omr_runtime' ? 0 : 1);
} catch (Throwable) {
    fwrite(STDERR, "No se pudo comprobar el arranque local.\n");
    exit(1);
}
'@ | php
    } else {
        php artisan serve --host=127.0.0.1 "--port=$Port" --tries=1 --no-reload
    }
    if ($LASTEXITCODE) { throw "Laravel terminó con código $LASTEXITCODE." }
} finally {
    foreach ($name in $previous.Keys) {
        if ($null -eq $previous[$name]) {
            Remove-Item -LiteralPath "Env:$name" -ErrorAction SilentlyContinue
        } else {
            [Environment]::SetEnvironmentVariable($name, $previous[$name], 'Process')
        }
    }
    Pop-Location
}
