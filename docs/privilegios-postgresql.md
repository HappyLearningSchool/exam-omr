# Separación de privilegios PostgreSQL · Fase 1.3.2

Objetivo exclusivo: PostgreSQL local `exam_omr` en `127.0.0.1:5432`, esquema `public`. El rol actual `exam_omr` es dueño de la base, de sus 15 tablas y de sus 10 secuencias, y es superusuario. No se encontraron membresías para ese rol, ACL explícitas en las tablas ni privilegios por defecto personalizados. Laravel utiliza PostgreSQL para sesiones, caché y colas.

| Rol | Responsabilidad |
|---|---|
| `exam_omr` existente | Custodia. Conserva propiedad de la base y privilegios de mantenimiento. Su credencial se retira del entorno de Laravel y se rota tras verificar el cambio. |
| `exam_omr_migrator` | Es dueño de los objetos Laravel y puede crear objetos en `public`. Tiene acceso independiente y puede cambiar el esquema y el historial de migraciones. Mantener sus credenciales fuera del proceso web. |
| `exam_omr_runtime` | Usa las tablas necesarias para la aplicación. Carece de propiedad, permisos de DDL, privilegios administrativos y membresía en los otros roles. |
| `exam_omr_admin` | Identidad de conexión exclusiva del CLI de vínculos. Lee las cuentas e instituciones, crea o revoca vínculos y agrega eventos de auditoría. Carece de DDL, escritura sobre concesiones y acceso a padrones o fotografías. |

La transferencia conserva filas, claves foráneas y valores de secuencia. Implica bloqueos DDL y cambia quién puede administrar los objetos. Programa una ventana local con Laravel y los trabajadores detenidos y conserva una copia verificable del esquema y los datos. Usa solo el clúster local y un cliente `psql` controlado por el custodio. Si ya existe alguno de los roles nuevos, detente y revisa sus permisos. El cambio revoca privilegios implícitos de `PUBLIC` sobre esta base y esquema. Confirma que ningún otro cliente autorizado los necesita.

## SQL para el custodio · propuesta sin ejecutar

En Docker, empieza con la [guía de arranque](postgresql-docker.md). En un volumen nuevo aplica primero la creación de roles. Después migra o restaura como migrador y vuelve a esta guía para aplicar los permisos del runtime. Usa la transferencia de propiedad solo si el inventario del destino confirma que ya hay tablas de Laravel pertenecientes al custodio.

Abre `psql` como custodio y verifica `\conninfo`. El bloque también comprueba la identidad del servidor. Los roles se crean sin contraseña inicial. Configura sus contraseñas mediante los avisos interactivos que figuran al final.

```sql
\set ON_ERROR_STOP on
BEGIN;
DO $guard$
BEGIN
    IF current_database() <> 'exam_omr'
       OR host(inet_server_addr()) IS DISTINCT FROM '127.0.0.1'
       OR inet_server_port() IS DISTINCT FROM 5432
       OR current_user <> 'exam_omr' THEN
        RAISE EXCEPTION 'Conexión fuera del entorno autorizado';
    END IF;
END;
$guard$;

CREATE ROLE exam_omr_migrator LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;
CREATE ROLE exam_omr_runtime LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;

REVOKE ALL ON DATABASE exam_omr FROM PUBLIC;
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT CONNECT ON DATABASE exam_omr TO exam_omr_migrator, exam_omr_runtime;
GRANT USAGE, CREATE ON SCHEMA public TO exam_omr_migrator;
GRANT USAGE ON SCHEMA public TO exam_omr_runtime;
COMMIT;
\password exam_omr_migrator
\password exam_omr_runtime
```

### Transferencia opcional de tablas existentes

Ejecuta este bloque solo en la base autorizada de la misma sesión, después de verificar la propiedad. Las tablas creadas o restauradas como migrador ya tienen el propietario correcto y omiten este bloque.

```sql
BEGIN;
DO $ownership$
DECLARE
    relation text;
BEGIN
    FOREACH relation IN ARRAY ARRAY[
        'cache', 'cache_locks', 'failed_jobs', 'institutional_permission_grants',
        'institutions', 'job_batches', 'jobs', 'migrations', 'password_reset_tokens',
        'roster_snapshot_entries', 'roster_snapshots', 'sessions', 'teacher_link_audits',
        'teacher_links', 'users'
    ] LOOP
        EXECUTE format('ALTER TABLE public.%I OWNER TO exam_omr_migrator', relation);
    END LOOP;
END;
$ownership$;
COMMIT;
```

### Permisos del runtime después de migrar o restaurar

Aplica este bloque una vez que existan todas las tablas, conectado como custodio a la misma base autorizada. Una copia anterior puede incluir el disparador histórico sobre concesiones. El nuevo procedimiento retira el permiso de actualización del runtime y ya no depende de ese disparador.

```sql
BEGIN;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.sessions, public.cache, public.cache_locks,
    public.jobs, public.job_batches, public.failed_jobs TO exam_omr_runtime;
GRANT SELECT ON public.users TO exam_omr_runtime;
GRANT INSERT (name, email, password, created_at, updated_at) ON public.users TO exam_omr_runtime;
GRANT SELECT ON public.institutions, public.institutional_permission_grants, public.teacher_links TO exam_omr_runtime;
GRANT SELECT, INSERT ON public.roster_snapshots,
    public.roster_snapshot_entries TO exam_omr_runtime;
GRANT USAGE ON SEQUENCE public.users_id_seq, public.jobs_id_seq, public.failed_jobs_id_seq,
    public.roster_snapshots_id_seq, public.roster_snapshot_entries_id_seq TO exam_omr_runtime;

COMMIT;
```

Al transferir cada tabla también se transfieren sus secuencias vinculadas por propiedad. Comprueba el inventario posterior. Si queda una secuencia con otro propietario, verifica su dependencia antes de autorizar una transferencia adicional. La tabla de restablecimiento de contraseñas y el historial de migraciones permanecen fuera de los permisos del runtime. Cuando una migración futura cree objetos, revisa sus permisos explícitamente. Evita un `GRANT` automático para todas las tablas.

## Configuración Laravel

### Separación del CLI docente

Para aplicar las restricciones pendientes en la base de desarrollo, sigue el [procedimiento de aplicación y reversión para el custodio](aplicacion-privilegios-docentes.md).

El esquema debe incluir las dos funciones de bloqueo. El custodio ejecuta [teacher-admin-role.sql](../scripts/teacher-admin-role.sql) conectado por TCP usando `-h 127.0.0.1` (no `localhost`, que puede resolver a `::1`, ni omitiendo `-h`) dentro del contenedor local a `exam_omr`. Si el rol ya existe, el script verifica sus atributos y membresías sin cambiar su contraseña. Si es nuevo, el custodio establece la contraseña con `\password exam_omr_admin`. Con las tablas disponibles, ejecuta [teacher-admin-privileges.sql](../scripts/teacher-admin-privileges.sql), manteniendo [user-credential-policy.sql](../scripts/user-credential-policy.sql) junto a él en `scripts/` (porque lo incluye mediante `\ir`). Este segundo archivo se puede repetir en `exam_omr` o `exam_omr_restore`. Revoca primero el acceso a las funciones para `PUBLIC` y ambos roles antes de conceder a cada rol solo su función.

Las dos funciones PostgreSQL de la migración conservan el bloqueo de fila con un propietario controlado, nombres de tablas calificados y `search_path` fijo. Runtime solo puede bloquear un vínculo vigente y el CLI solo puede bloquear la concesión que verifica. Ninguna función escribe datos. El custodio conserva la administración de concesiones.

### Contraseñas locales

Laravel verifica los hashes existentes al iniciar sesión. La actualización automática del hash durante el login está desactivada porque requeriría conceder al runtime permiso SQL de cambiar contraseñas de cualquier cuenta, incluidas las operadoras. El runtime conserva la creación de cuentas locales y la lectura necesaria para autenticar. La reaplicación de ACL retira la actualización de contraseñas y del token de recuerdo a runtime y al CLI docente. No se añadió ninguna función PostgreSQL con privilegios elevados para contraseñas.

Para recuperación o cambio de contraseña, el custodio verifica la identidad y autorización por el procedimiento institucional y registra el motivo sin registrar contraseñas. En una terminal privada, carga las credenciales de mantenimiento de `exam_omr` en el entorno de ese proceso, con host `127.0.0.1`, puerto `5432` y base `exam_omr`. Ejecuta `php artisan exam-omr:reset-local-password ID_USUARIO_LOCAL`. El comando solicita la contraseña nueva dos veces sin mostrarla y revoca las sesiones de base de datos y los tokens anteriores en la misma transacción. Retira las credenciales de mantenimiento al cerrar la terminal. No hay una ruta HTTP de autoservicio de contraseñas en esta fase.

- En el entorno de ejecución usa `DB_CONNECTION=pgsql`, `DB_USERNAME=exam_omr_runtime` y el secreto de ese rol en `DB_PASSWORD`. Conserva el host, puerto y base locales. Deja `DB_URL` sin configurar para evitar que sobrescriba esas opciones.
- El proceso de mantenimiento autorizado inyecta `DB_MIGRATION_USERNAME=exam_omr_migrator` y `DB_MIGRATION_PASSWORD` de forma temporal. La conexión `pgsql_migrator` comparte host, puerto y base con la aplicación y utiliza exclusivamente esas credenciales para autenticarse. Quita el secreto del proceso al terminar. Genera cualquier caché de configuración que use el sitio exclusivamente con credenciales de runtime. Utiliza configuración sin caché en el proceso aislado de migración.

```powershell
php artisan migrate:status --database=pgsql_migrator
php artisan migrate --database=pgsql_migrator
```

## Verificación antes de la primera concesión

1. Con el custodio, revisa `\du`, `\dn+ public`, `\dp public.*` y los propietarios de tablas y secuencias. Comprueba que runtime carece de membresías de custodia o migración, que migrador posee los objetos Laravel y que custodio conserva acceso de mantenimiento.
2. Con el runtime, comprueba que `has_schema_privilege(current_user, 'public', 'CREATE')` es falso y que `SELECT public.lock_active_teacher_link(NULL, NULL)` puede ejecutarse. Las siguientes sentencias independientes deben fallar con SQLSTATE `42501`. Son pruebas sin filas de entrada. Ejecuta la prueba DDL dentro de una transacción y termina con `ROLLBACK` incluso ante un permiso inesperado.

```sql
INSERT INTO public.institutional_permission_grants (institution_id, user_id, permission, approval_reference, granted_at)
SELECT id, user_id, permission, approval_reference, granted_at
FROM public.institutional_permission_grants WHERE false;
UPDATE public.institutional_permission_grants SET id = id WHERE false;
UPDATE public.institutional_permission_grants SET revoked_at = CURRENT_TIMESTAMP WHERE false;
DELETE FROM public.institutional_permission_grants WHERE false;
BEGIN;
CREATE TABLE public.exam_omr_role_probe (id integer);
ROLLBACK;
```

3. Comprueba las rutas de autenticación y académicas con las pruebas existentes en un entorno aislado. Después del cambio local, verifica que `GET /login` funciona con sesiones y caché en PostgreSQL. Con una cuenta existente sin vínculo, las asignaciones deben quedar denegadas antes de llamar a Cuaderno. Para probar escrituras académicas positivas usa exclusivamente una base de ensayo y respuestas simuladas.
4. Con el migrador, comprueba el estado de las migraciones. En la base local preparada no se esperan migraciones pendientes. Verifica el permiso DDL con `BEGIN`, `CREATE TABLE public.exam_omr_role_probe (id integer)`, `ROLLBACK` si necesitas comprobarlo allí.
5. Confirma que concesiones, vínculos, auditorías y fotografías siguen vacíos. Luego rota la credencial anterior de custodia y verifica que Laravel reconecta como `exam_omr_runtime`. Conserva la evidencia del cambio antes de iniciar la primera concesión.
