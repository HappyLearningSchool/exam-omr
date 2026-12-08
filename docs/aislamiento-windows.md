# Aislamiento Windows del CLI docente

Conserva la cuenta operativa actual para el CLI y usa una cuenta Windows estándar independiente para Laravel web. La cuenta web solo debe poder leer y ejecutar el código y sus dependencias. El lanzador web escribe caché, vistas y logs en su propio perfil. La contraseña administrativa sigue fuera del repositorio y se inyecta solo en el CLI. No registres esa contraseña como variable de usuario o de equipo.

## Pasos manuales del custodio

Realiza estos pasos desde una consola elevada autorizada. Elige otra cuenta estándar existente si ya está dedicada y cumple los mismos controles. No compartas la cuenta operativa ni sus credenciales con la cuenta web. Comprueba que la cuenta web carece de membresía directa o indirecta en Administradores y de acceso al motor Docker, a credenciales de custodia o migración y a tareas que ejecuten comandos con esas identidades.

```powershell
$webName = 'ExamOmrWeb'
$web = "$env:COMPUTERNAME\$webName"
$password = Read-Host 'Contraseña de la nueva cuenta Windows web' -AsSecureString
New-LocalUser -Name $webName -Password $password -Description 'Runtime Laravel local de exam-omr'
Remove-Variable password
Get-LocalGroupMember -SID 'S-1-5-32-544'
if (Get-LocalGroup -Name 'docker-users' -ErrorAction SilentlyContinue) {
    Get-LocalGroupMember -Group 'docker-users'
}
```

Identifica las rutas del proyecto y el archivo administrativo que ya existe. El propietario debe ser la cuenta operativa autorizada. Restringe el archivo a lectura para esa cuenta y control completo para `SYSTEM`. No cambies su contenido ni copies este archivo al perfil web.

```powershell
$repo = 'C:\Users\User\Documents\exam-omr'
$adminFile = 'C:\Users\User\AppData\Local\exam-omr-docker\laravel\teacher-admin-password'
$adminSid = ([Security.Principal.NTAccount]'<EQUIPO\cuenta-operativa-autorizada>').Translate(
    [Security.Principal.SecurityIdentifier])
$systemSid = [Security.Principal.SecurityIdentifier]::new('S-1-5-18')
$acl = [Security.AccessControl.FileSecurity]::new()
$acl.SetOwner($adminSid)
$acl.SetAccessRuleProtection($true, $false)
$acl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new($adminSid, 'Read', 'Allow'))
$acl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new($systemSid, 'FullControl', 'Allow'))
[IO.FileSystemAclExtensions]::SetAccessControl([IO.FileInfo]::new($adminFile), $acl)

# Niega acceso web a los archivos locales de entorno antes de exponer el código.
Get-ChildItem -LiteralPath $repo -File -Force | Where-Object Name -Like '.env*' | ForEach-Object {
    icacls $_.FullName /deny "${web}:(R)"
    if ($LASTEXITCODE) { throw 'No se pudo proteger un archivo de entorno.' }
}
icacls $repo /grant "${web}:(OI)(CI)(RX)"
if ($LASTEXITCODE) { throw 'No se pudo conceder acceso de lectura al código.' }
```

Revisa los permisos efectivos de la cuenta web. La concesión de lectura no elimina permisos de escritura preexistentes obtenidos por otros grupos. Retira cualquier escritura efectiva sobre código, dependencias, scripts, `bootstrap/cache` compartido y configuración. Si las ACL heredadas impiden garantizarlo, usa una copia de código controlada por el custodio con permisos de solo lectura para web. Mantén `.env` y cualquier variante privada inaccesibles para web.

Inicia una sesión con perfil para la cuenta web y verifica que PHP 8.4 y PowerShell 7 son accesibles como ejecutables confiables. Obtén el destino del perfil con `$env:LOCALAPPDATA` en esa sesión. El custodio debe provisionar en ese perfil únicamente `exam-omr-docker/runtime-password` y `exam-omr-docker/laravel/app-key`. Copia la **clave Laravel ya existente** desde la cuenta autorizada mediante un canal privado, sin mostrarla ni regenerarla. Protege ambos archivos frente a otras cuentas. Carga `CUADERNO_API_URL`, `CUADERNO_INSTITUTION_CODE` y `CUADERNO_OMR_TOKEN` en la sesión web mediante el mecanismo privado autorizado. Con esta separación la cuenta web no depende del archivo `.env` existente.

## Arranque y verificación

En una sesión PowerShell 7 abierta con la cuenta web, usa la **ruta real** del archivo administrativo que verificó el custodio. Un archivo inexistente o un error distinto de acceso denegado no acredita el control y detiene el lanzador.

```powershell
Set-Location -LiteralPath 'C:\Users\User\Documents\exam-omr'
$adminFile = 'C:\Users\User\AppData\Local\exam-omr-docker\laravel\teacher-admin-password'
.\scripts\start-local.ps1 -AdminCredentialPath $adminFile -Check
.\scripts\start-local.ps1 -AdminCredentialPath $adminFile
```

Comprueba HTTP 200 en `http://127.0.0.1:8000/login`. El diagnóstico debe confirmar el rol `exam_omr_runtime` y que el secreto administrativo está ausente. Conserva evidencia binaria de acceso denegado sin imprimir contenido del archivo.

En otra sesión PowerShell 7, bajo la cuenta operativa, ejecuta:

```powershell
Set-Location -LiteralPath 'C:\Users\User\Documents\exam-omr'
.\scripts\start-teacher-admin.ps1 -Check
# Solo después de una autorización institucional posterior:
# .\scripts\start-teacher-admin.ps1 -OperatorId ID_OPERADOR -UserId ID_USUARIO -TeacherId ID_DOCENTE
# Añade -Revoke para una revocación autorizada.
```

El diagnóstico administrativo es de solo lectura y debe confirmar `exam_omr_admin` y `exam_omr`. No hace falta crear un vínculo real para verificarlo. Comprueba que la variable administrativa se restaura al salir, que el proceso web no puede usar esa conexión y que el secreto no aparece en los logs privados de ninguno de los procesos. No cierres la auditoría si ambas comprobaciones se realizaron bajo la misma cuenta Windows.
