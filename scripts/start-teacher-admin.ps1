[CmdletBinding(DefaultParameterSetName = 'Operation')]
param(
    [Parameter(Mandatory, ParameterSetName = 'Operation')]
    [ValidatePattern('^[1-9][0-9]*$')]
    [string] $OperatorId,
    [Parameter(Mandatory, ParameterSetName = 'Operation')]
    [ValidatePattern('^[1-9][0-9]*$')]
    [string] $UserId,
    [Parameter(Mandatory, ParameterSetName = 'Operation')]
    [ValidatePattern('^[1-9][0-9]{0,39}$')]
    [string] $TeacherId,
    [Parameter(ParameterSetName = 'Operation')]
    [switch] $Revoke,
    [Parameter(Mandatory, ParameterSetName = 'Check')]
    [switch] $Check
)

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$path = Join-Path $env:LOCALAPPDATA 'exam-omr-docker/laravel/teacher-admin-password'
if (-not (Test-Path -LiteralPath $path -PathType Leaf)) {
    throw 'La credencial privada del CLI administrativo no está disponible para esta cuenta Windows.'
}
if ((Get-Item -LiteralPath $path -Force).Attributes -band [IO.FileAttributes]::ReparsePoint) {
    throw 'La credencial administrativa debe ser un archivo privado, no un enlace.'
}

$acl = Get-Acl -LiteralPath $path
$owner = [Security.Principal.WindowsIdentity]::GetCurrent().User.Value
$identities = $acl.GetAccessRules($true, $true, [Security.Principal.SecurityIdentifier])
if (-not $acl.AreAccessRulesProtected -or
    $acl.GetOwner([Security.Principal.SecurityIdentifier]).Value -ne $owner -or
    @($identities | Where-Object { $_.IdentityReference.Value -notin @($owner, 'S-1-5-18') }).Count) {
    throw 'El custodio debe comprobar el propietario y restringir la ACL de la credencial administrativa.'
}

$secret = [IO.File]::ReadAllText($path).Trim()
if (-not $secret) { throw 'La credencial administrativa está vacía.' }
$settings = @{
    OMR_TEACHER_ADMIN_PASSWORD = $secret
    APP_DEBUG = 'false'
    DB_HOST = '127.0.0.1'
    DB_PORT = '5432'
    DB_DATABASE = 'exam_omr'
}
$previous = @{}
Push-Location -LiteralPath $project
try {
    if ($env:APP_CONFIG_CACHE -or (Test-Path -LiteralPath 'bootstrap/cache/config.php')) {
        throw 'Ejecuta el CLI con configuración sin caché en la terminal administrativa.'
    }
    foreach ($name in $settings.Keys) {
        $previous[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
        [Environment]::SetEnvironmentVariable($name, $settings[$name], 'Process')
    }
    if ($Check) {
        @'
<?php
try {
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $db = app(App\Modules\InstitutionalAccess\TeacherAdminConnection::class)->open();
    $result = $db->selectOne('select current_user as role, current_database() as database');
    echo json_encode($result), PHP_EOL;
    exit($result->role === 'exam_omr_admin' && $result->database === 'exam_omr' ? 0 : 1);
} catch (Throwable) {
    fwrite(STDERR, "No se pudo verificar la conexión administrativa.\n");
    exit(1);
}
'@ | php
    } else {
        $arguments = @('cuaderno:link-teacher', $OperatorId, $UserId, $TeacherId)
        if ($Revoke) { $arguments += '--revoke' }
        php artisan @arguments
    }
    if ($LASTEXITCODE) { throw "El CLI administrativo terminó con código $LASTEXITCODE." }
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
