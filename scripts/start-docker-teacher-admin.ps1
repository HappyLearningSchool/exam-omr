[CmdletBinding(DefaultParameterSetName = 'Check')]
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
    [Parameter(ParameterSetName = 'Check')]
    [switch] $Check
)

$ErrorActionPreference = 'Stop'
Push-Location -LiteralPath (Split-Path -Parent $PSScriptRoot)
$previous = $env:OMR_LARAVEL_IMAGE_ID
try {
    $web = docker ps --filter 'label=com.docker.compose.project=exam-omr-web' --filter 'label=com.docker.compose.service=web' --format '{{.ID}}'
    if ($LASTEXITCODE -or @($web).Count -ne 1 -or -not $web) {
        throw 'Se requiere exactamente un contenedor web activo.'
    }
    $runningImage = docker inspect --format '{{.Image}}' $web
    if ($LASTEXITCODE -or $runningImage -cnotmatch '^sha256:[a-f0-9]{64}$') {
        throw 'No se pudo comprobar la imagen del contenedor web.'
    }
    $expectedImage = docker image inspect --format '{{.Id}}' exam-omr-laravel:local
    if ($LASTEXITCODE -or $runningImage -cne $expectedImage) {
        throw 'La imagen web no coincide con la imagen Laravel preparada. Actualiza web antes de usar el CLI.'
    }

    $env:OMR_LARAVEL_IMAGE_ID = $runningImage
    [string[]] $arguments = if ($PSCmdlet.ParameterSetName -eq 'Operation') { @($OperatorId, $UserId, $TeacherId) } else { @('--check') }
    if ($Revoke) { $arguments += '--revoke' }
    docker compose --env-file NUL -f compose.laravel-admin.yml run --rm --no-deps teacher-admin @arguments
    if ($LASTEXITCODE) { throw "El CLI Docker terminó con código $LASTEXITCODE." }
} finally {
    if ($null -eq $previous) {
        Remove-Item Env:OMR_LARAVEL_IMAGE_ID -ErrorAction SilentlyContinue
    } else {
        $env:OMR_LARAVEL_IMAGE_ID = $previous
    }
    Pop-Location
}
