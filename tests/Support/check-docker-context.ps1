$ErrorActionPreference = 'Stop'
$project = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../..')).Path
$tmp = [IO.Path]::GetTempPath()
$root = Join-Path $tmp ('exam-omr-context-' + [guid]::NewGuid().ToString('N'))
$context = Join-Path $root 'context'
$output = Join-Path $root 'export'
$excluded = @(
    'public/extra.html', 'public/backup.sql', 'app/roster.sqlite', 'app/local.db',
    'config/backup.sql.gz', 'bootstrap/cache/config.php', '.env', '.env.testing',
    'storage/logs/laravel.log', 'app/teacher-admin-password', 'routes/editor.php~',
    'vendor/autoload.php'
)
$included = @('public/index.php', 'public/robots.txt', 'app/Example.php', 'resources/views/login.blade.php')

try {
    foreach ($path in $excluded + $included) {
        $file = Join-Path $context $path
        $null = New-Item -ItemType Directory -Path (Split-Path -Parent $file) -Force
        [IO.File]::WriteAllText($file, 'synthetic fixture')
    }
    Copy-Item -LiteralPath (Join-Path $project '.dockerignore') -Destination (Join-Path $context '.dockerignore')
    @'
FROM scratch
COPY . /
'@ | docker build --quiet --output "type=local,dest=$output" -f - $context
    if ($LASTEXITCODE) { throw 'Falló la construcción del contexto sintético.' }
    foreach ($path in $excluded) {
        if (Test-Path -LiteralPath (Join-Path $output $path)) { throw "El contexto incluyó $path." }
    }
    foreach ($path in $included) {
        if (-not (Test-Path -LiteralPath (Join-Path $output $path))) { throw "El contexto excluyó $path." }
    }
    Write-Output "Contexto Docker verificado: $($excluded.Count) exclusiones y $($included.Count) inclusiones."
} finally {
    if (Test-Path -LiteralPath $root) {
        $resolved = (Resolve-Path -LiteralPath $root).Path
        if ($resolved -ne [IO.Path]::GetFullPath($root) -or
            [IO.Path]::GetDirectoryName($resolved) -ne [IO.Path]::GetFullPath($tmp).TrimEnd('\', '/') -or
            [IO.Path]::GetFileName($resolved) -notmatch '^exam-omr-context-[a-f0-9]{32}$') {
            throw 'El directorio temporal no coincide con la ruta esperada.'
        }
        Remove-Item -LiteralPath $resolved -Recurse -Force
    }
}
