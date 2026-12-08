# PostgreSQL de desarrollo en Docker

El proyecto Compose `exam-omr-dev` usa la imagen oficial `postgres:16.16-alpine`, inicializa `exam_omr` y publica PostgreSQL exclusivamente en `127.0.0.1:5432`. El volumen `exam-omr-dev_postgres_data` conserva los datos al detener o recrear el contenedor. El Compose de auditoría anterior, `compose.postgres-test.yml`, sigue disponible para pruebas aisladas y usa almacenamiento temporal.

El traslado local comprobó que la base anterior tenía las cinco migraciones y que sus otras 14 tablas estaban vacías. Se apagó el servidor de Windows, se conservó su directorio original y se verificó una copia de sus 1355 archivos mediante SHA-256. Docker recreó el contenedor en el puerto definitivo usando el mismo volumen de la validación en puerto alternativo.

## Antes de liberar el puerto

Si Windows ya escucha en el puerto 5432, identifica el proceso y la base. El clúster de auditoría portátil se apagó al terminar la Fase 1.2. El clúster de desarrollo creado posteriormente en `%LOCALAPPDATA%\exam-omr-postgres\data` es independiente. Mientras esté activo, conserva su directorio y respalda `exam_omr` antes de detenerlo. No arranques Compose en el mismo puerto hasta confirmar que está libre.

Con un cliente PostgreSQL 16 de confianza que pueda acceder a la instancia antigua, estos comandos generan un archivo lógico privado y comprueban su catálogo. Sustituye la ruta por una carpeta privada fuera del repositorio. El custodio introduce la contraseña al solicitarla.

```powershell
pg_dump -h 127.0.0.1 -p 5432 -U exam_omr -W -Fc -f "<ruta-privada>\exam-omr-windows.dump" exam_omr
pg_restore --list "<ruta-privada>\exam-omr-windows.dump"
```

Comprueba el código de salida de cada comando y conserva la copia. Solo entonces detén el clúster antiguo con su `pg_ctl`: usa `-D` apuntando a ese directorio de datos, `-m fast -w stop` y comprueba que el puerto quedó libre. Conserva el directorio original hasta validar la restauración. Este cliente y el binario antiguo solo se necesitan para el traslado.

## Arranque

Crea un archivo privado fuera del repositorio con la contraseña del custodio en una sola línea. Restringe su acceso al custodio y a Docker. La contraseña se usa al inicializar un volumen vacío. Si el volumen ya contiene una base, cambiar el archivo no cambia la contraseña del servidor.

Desde PowerShell en la raíz del repositorio:

```powershell
$env:OMR_POSTGRES_PASSWORD_FILE = '<ruta-absoluta-privada-del-archivo>'
docker compose --env-file NUL up -d --wait
docker compose --env-file NUL ps
docker volume inspect exam-omr-dev_postgres_data
docker compose --env-file NUL logs --tail 100 postgres
docker compose --env-file NUL stop postgres
```

Usa `stop postgres` cuando quieras detener el servicio. `--env-file NUL` evita que Compose lea el `.env` de Laravel. Laravel sigue usando la conexión local por TCP desde su proceso de desarrollo.

## Roles y esquema

Laravel puede ejecutarse con los servicios separados de la [guía de aislamiento Docker](laravel-docker.md). Esos servicios reutilizan la red existente y permiten operar web y CLI sin arrancar PostgreSQL desde sus definiciones.

Compose inicializa únicamente el custodio de PostgreSQL `exam_omr`. Los cambios de roles, propiedad y permisos son operaciones explícitas del custodio. Para abrir la consola PostgreSQL del contenedor:

```powershell
docker compose --env-file NUL exec postgres psql -h 127.0.0.1 -U exam_omr -W -d exam_omr
```

1. Sigue la sección de creación de roles de la [guía de privilegios](privilegios-postgresql.md). La conexión debe ser a `exam_omr` desde el interior del contenedor. Confirma la identidad del servidor antes de aplicar SQL.
2. En un volumen nuevo, elige **migrar desde cero o restaurar**. Para una instalación nueva, inyecta las credenciales del migrador exclusivamente en ese proceso y ejecuta `php artisan migrate --database=pgsql_migrator` tras verificar por conexión la base y el rol. Si se va a recuperar la base anterior, restaura primero en el destino vacío como migrador y después ejecuta `php artisan migrate:status --database=pgsql_migrator`. Aplica únicamente migraciones pendientes. Evita inicializar el esquema antes de restaurar un respaldo completo.
3. Aplica los permisos explícitos del runtime según la guía. El migrador ya será propietario de los objetos que creó o restauró. Verifica los propietarios, las pruebas de denegación y el estado de las migraciones antes de iniciar Laravel con el runtime.
4. Conserva el `.env` existente. Para el proceso Laravel, proporciona `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=exam_omr`, `DB_USERNAME=exam_omr_runtime` y su contraseña por el entorno privado. Deja `DB_URL` vacío y usa configuración sin caché de una sesión anterior. Comprueba que Laravel se conecta como runtime a la instancia del contenedor. Verifica el esquema con el migrador y repite las comprobaciones de la guía antes de cualquier concesión institucional.

Para arrancar Laravel en Windows, usa PowerShell 7 y ejecuta el lanzador desde la raíz del repositorio. El lanzador lee `%LOCALAPPDATA%\exam-omr-docker\runtime-password` y configura la conexión de ejecución `exam_omr_runtime` en el entorno de Laravel.

Si la cuenta actual custodia la credencial de vínculos docentes, el lanzador rechaza iniciar web con ella. Usa el [procedimiento de aislamiento Windows](aislamiento-windows.md) para preparar la cuenta web y verificar que no puede leer el secreto CLI.

```powershell
.\scripts\start-local.ps1 -Check
.\scripts\start-local.ps1
```

La primera ejecución genera 32 bytes con un generador criptográfico de Windows y guarda la clave con el prefijo `base64:` en `%LOCALAPPDATA%\exam-omr-docker\laravel\app-key`. La carpeta y el archivo tienen ACL sin herencia, restringidas a la cuenta de Windows que inicia Laravel y a `SYSTEM`. Los reinicios leen el mismo archivo. Si el archivo existe pero es inválido, el lanzador se detiene para que se recupere la clave original. Conserva una copia privada de la clave junto con los respaldos protegidos.

El lanzador utiliza la clave solo en el entorno de proceso y no cambia `.env`. Si detecta una caché de configuración, se detiene. Retira esa caché local mediante `php artisan config:clear` antes de repetir el arranque. El modo `-Check` informa si la clave se cargó, si hay caché y cuál es la identidad de la conexión PostgreSQL. Detén el servidor con `Ctrl+C`.

## Respaldo y restauración

El destino del respaldo debe estar fuera del repositorio y ser accesible solo para custodios. El archivo puede contener datos privados. El siguiente flujo escribe el archivo binario dentro del contenedor y lo copia intacto a Windows.

```powershell
docker compose --env-file NUL exec postgres pg_dump -h 127.0.0.1 -U exam_omr -W -Fc -f /tmp/exam-omr.dump exam_omr
docker compose --env-file NUL cp postgres:/tmp/exam-omr.dump "<ruta-privada>\exam-omr.dump"
docker compose --env-file NUL exec postgres pg_restore --list /tmp/exam-omr.dump
```

Para ensayar una restauración, crea una base nueva y separada. El archivo recupera objetos y datos, y la política de roles se aplica explícitamente al destino. Preserva el respaldo y la base original.

```powershell
docker compose --env-file NUL cp "<ruta-privada>\exam-omr.dump" postgres:/tmp/exam-omr-restore.dump
docker compose --env-file NUL exec postgres createdb -h 127.0.0.1 -U exam_omr -W --owner=exam_omr_migrator exam_omr_restore
docker compose --env-file NUL exec postgres pg_restore -h 127.0.0.1 -U exam_omr_migrator -W -d exam_omr_restore --no-owner --no-acl --exit-on-error --single-transaction /tmp/exam-omr-restore.dump
```

Para el traslado inicial a Docker, usa la misma restauración con destino `exam_omr` únicamente después de confirmar que es el contenedor correcto y que su esquema está vacío. Mantén web, CLI y otros clientes detenidos o sin acceso al destino hasta completar esta secuencia:

1. Verifica los roles con el custodio y prepara el destino. Restaura como migrador para que las funciones y objetos tengan el propietario esperado.
2. Reaplica los [privilegios base del runtime](privilegios-postgresql.md#permisos-del-runtime-después-de-migrar-o-restaurar) y ejecuta `teacher-admin-privileges.sql`, incluso cuando los roles ya existan. `--no-acl` requiere volver a aplicar las revocaciones explícitas sobre funciones.
3. Comprueba el propietario de ambas funciones y el `search_path` efectivo. Verifica en el catálogo que ninguna tiene `EXECUTE` para `PUBLIC`, que runtime solo puede ejecutar `lock_active_teacher_link`, que admin solo puede ejecutar `lock_teacher_link_grant` y que ninguno puede actualizar `users.password`.
4. Compara esquema, historial de migraciones y conteos con el origen y recién entonces habilita los procesos de aplicación.
