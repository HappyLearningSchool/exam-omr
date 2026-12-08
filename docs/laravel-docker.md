# Laravel web y CLI docente en Docker

Los dos servicios usan `exam-omr-laravel:local`, construida una sola vez desde el mismo código y `composer.lock`. Las definiciones solo se conectan a la red externa existente `exam-omr-dev_default`. PostgreSQL permanece bajo su Compose original y se resuelve como `postgres:5432`.

## Web

En PowerShell 7, desde el repositorio, apunta las variables a archivos privados existentes fuera de él. Usa la clave Laravel persistente y el token autorizado. Cada archivo debe contener solo el valor correspondiente. El archivo de Cuaderno para Docker se puede provisionar desde la credencial ya autorizada mediante el custodio, sin cambiar el `.env` existente.

```powershell
$private = Join-Path $env:LOCALAPPDATA 'exam-omr-docker'
$env:OMR_WEB_APP_KEY_FILE = Join-Path $private 'laravel/app-key'
$env:OMR_WEB_RUNTIME_PASSWORD_FILE = Join-Path $private 'runtime-password'
$env:OMR_WEB_CUADERNO_TOKEN_FILE = Join-Path $private 'laravel/cuaderno-web-token'
docker compose --env-file NUL -f compose.laravel-web.yml up -d --build web
docker compose --env-file NUL -f compose.laravel-web.yml ps
Invoke-WebRequest http://127.0.0.1:8000/login | Select-Object StatusCode
```

Web escucha solo en loopback del anfitrión. Usa `exam_omr_runtime` y recibe tres montajes privados de lectura. Carece del secreto docente administrativo, de un montaje del repositorio y del socket Docker. El arranque rechaza un montaje administrativo accidental. El contenedor corre sin root y con raíz de solo lectura, y su almacenamiento temporal se pierde al recrearlo.

## CLI docente

En una terminal autorizada y con la imagen web ya construida:

```powershell
$private = Join-Path $env:LOCALAPPDATA 'exam-omr-docker'
$env:OMR_CLI_ADMIN_PASSWORD_FILE = Join-Path $private 'laravel/teacher-admin-password'
try {
    .\scripts\start-docker-teacher-admin.ps1 -Check
    # Solo después de la autorización institucional:
    # .\scripts\start-docker-teacher-admin.ps1 -OperatorId ID_OPERADOR -UserId ID_USUARIO -TeacherId TEACHER_ID
    # Para revocar, añade -Revoke.
} finally {
    Remove-Item Env:OMR_CLI_ADMIN_PASSWORD_FILE -ErrorAction SilentlyContinue
}
```

El CLI monta solo su contraseña PostgreSQL. Laravel lee el archivo después de confirmar el modo CLI, se autentica como `exam_omr_admin` y valida la identidad del rol. El comando sigue solicitando la contraseña Laravel del operador y las referencias institucionales. El contenedor no publica puertos, tiene almacenamiento temporal independiente y se elimina al terminar. No uses `--service-ports` ni montes el socket Docker.

El lanzador compara el ID de la imagen del contenedor web activo con el de la imagen de aplicación preparada. Si difieren, se detiene antes de montar el secreto administrativo. Si coinciden, Compose ejecuta el CLI con ese ID inmutable. Para actualizar ambos servicios, vuelve a ejecutar el comando `up -d --build web` de esta guía, confirma el arranque y ejecuta de nuevo `-Check`. Un build manual por sí solo no cambia el contenedor web en ejecución.

## Verificaciones

- Compara el ID, la imagen, la hora de inicio, el estado y el volumen de PostgreSQL antes y después. Ningún Compose Laravel declara ese servicio ni ejecuta migraciones.
- Inspecciona únicamente nombres y destinos de montajes y nombres de variables. Comprueba desde web que el archivo administrativo y sus variables están ausentes. Prueba el diagnóstico CLI desde web y exige que falle.
- Confirma que el CLI efímero comparte el ID de imagen con web, carece de puertos y desaparece al finalizar.
- Verifica los permisos con sentencias sin filas de entrada y transacciones revertidas. Para pruebas de vínculos, usa el ensayo PostgreSQL que reproduce las tablas relevantes en un esquema temporal y revierte la transacción completa. No aplica migraciones.

El aislamiento protege los secretos frente al proceso web. Quien controla Docker Desktop o puede leer los archivos privados del anfitrión sigue dentro del perímetro de confianza. El servidor HTTP de esta imagen es para desarrollo local.
