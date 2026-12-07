# Separación de privilegios PostgreSQL · Fase 1.3.2

Objetivo exclusivo: PostgreSQL local `exam_omr` en `127.0.0.1:5432`, esquema `public`. El rol actual `exam_omr` es dueño de la base, de sus 15 tablas y de sus 10 secuencias, y es superusuario. No se encontraron membresías para ese rol, ACL explícitas en las tablas ni privilegios por defecto personalizados. Laravel utiliza PostgreSQL para sesiones, caché y colas.

| Rol | Responsabilidad |
|---|---|
| `exam_omr` existente | Custodia. Conserva propiedad de la base y privilegios de mantenimiento. Su credencial se retira del entorno de Laravel y se rota tras verificar el cambio. |
| `exam_omr_migrator` | Es dueño de los objetos Laravel y puede crear objetos en `public`. Tiene acceso independiente y puede cambiar el esquema y el historial de migraciones. Mantener sus credenciales fuera del proceso web. |
| `exam_omr_runtime` | Usa las tablas necesarias para la aplicación. Carece de propiedad, permisos de DDL, privilegios administrativos y membresía en los otros roles. |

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

Aplica este bloque una vez que existan todas las tablas, conectado como custodio a la misma base autorizada. Tras una restauración que ya incluya el disparador de una copia Docker, revisa el disparador y omite su recreación si coincide con este bloque. Reaplica los permisos explícitos.

```sql
BEGIN;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.sessions, public.cache, public.cache_locks,
    public.jobs, public.job_batches, public.failed_jobs TO exam_omr_runtime;
GRANT SELECT, INSERT ON public.users TO exam_omr_runtime;
GRANT UPDATE (password, updated_at) ON public.users TO exam_omr_runtime;
GRANT SELECT ON public.institutions, public.institutional_permission_grants TO exam_omr_runtime;
GRANT SELECT, INSERT ON public.teacher_links, public.roster_snapshots,
    public.roster_snapshot_entries TO exam_omr_runtime;
GRANT UPDATE (revoked_at, updated_at) ON public.teacher_links TO exam_omr_runtime;
GRANT INSERT ON public.teacher_link_audits TO exam_omr_runtime;
GRANT USAGE ON SEQUENCE public.users_id_seq, public.jobs_id_seq, public.failed_jobs_id_seq,
    public.teacher_links_id_seq, public.roster_snapshots_id_seq, public.roster_snapshot_entries_id_seq,
    public.teacher_link_audits_id_seq TO exam_omr_runtime;

-- PostgreSQL exige UPDATE sobre una columna para SELECT FOR UPDATE.
-- El disparador niega cualquier UPDATE directo de concesiones por el runtime.
CREATE FUNCTION public.deny_runtime_grant_update() RETURNS trigger
LANGUAGE plpgsql SECURITY INVOKER SET search_path = pg_catalog AS $deny$
BEGIN
    IF current_user = 'exam_omr_runtime' THEN
        RAISE EXCEPTION 'El runtime no puede modificar concesiones' USING ERRCODE = '42501';
    END IF;
    RETURN NULL;
END;
$deny$;
ALTER FUNCTION public.deny_runtime_grant_update() OWNER TO exam_omr_migrator;
CREATE TRIGGER deny_runtime_grant_update
    BEFORE UPDATE ON public.institutional_permission_grants
    FOR EACH STATEMENT EXECUTE FUNCTION public.deny_runtime_grant_update();
GRANT UPDATE (id) ON public.institutional_permission_grants TO exam_omr_runtime;

COMMIT;
```

Al transferir cada tabla también se transfieren sus secuencias vinculadas por propiedad. Comprueba el inventario posterior. Si queda una secuencia con otro propietario, verifica su dependencia antes de autorizar una transferencia adicional. La tabla de restablecimiento de contraseñas y el historial de migraciones permanecen fuera de los permisos del runtime. Cuando una migración futura cree objetos, revisa sus permisos explícitamente. Evita un `GRANT` automático para todas las tablas.

## Configuración Laravel

- En el entorno de ejecución usa `DB_CONNECTION=pgsql`, `DB_USERNAME=exam_omr_runtime` y el secreto de ese rol en `DB_PASSWORD`. Conserva el host, puerto y base locales. Deja `DB_URL` sin configurar para evitar que sobrescriba esas opciones.
- El proceso de mantenimiento autorizado inyecta `DB_MIGRATION_USERNAME=exam_omr_migrator` y `DB_MIGRATION_PASSWORD` de forma temporal. La conexión `pgsql_migrator` comparte host, puerto y base con la aplicación y utiliza exclusivamente esas credenciales para autenticarse. Quita el secreto del proceso al terminar. Genera cualquier caché de configuración que use el sitio exclusivamente con credenciales de runtime. Utiliza configuración sin caché en el proceso aislado de migración.

```powershell
php artisan migrate:status --database=pgsql_migrator
php artisan migrate --database=pgsql_migrator
```

## Verificación antes de la primera concesión

1. Con el custodio, revisa `\du`, `\dn+ public`, `\dp public.*` y los propietarios de tablas y secuencias. Comprueba que runtime carece de membresías de custodia o migración, que migrador posee los objetos Laravel y que custodio conserva acceso de mantenimiento.
2. Con el runtime, comprueba que `has_schema_privilege(current_user, 'public', 'CREATE')` es falso y que `SELECT id FROM public.institutional_permission_grants WHERE false FOR UPDATE` funciona. Las siguientes sentencias independientes deben fallar con SQLSTATE `42501`. Son pruebas sin filas de entrada. Ejecuta la prueba DDL dentro de una transacción y termina con `ROLLBACK` incluso ante un permiso inesperado.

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
4. Con el migrador, comprueba el estado de las cinco migraciones y ejecuta las migraciones desde cero en una base aislada de ensayo. En la base local existente no se esperan migraciones pendientes. Verifica el permiso DDL con `BEGIN`, `CREATE TABLE public.exam_omr_role_probe (id integer)`, `ROLLBACK` si necesitas comprobarlo allí.
5. Confirma que concesiones, vínculos, auditorías y fotografías siguen vacíos. Luego rota la credencial anterior de custodia y verifica que Laravel reconecta como `exam_omr_runtime`. Conserva la evidencia del cambio antes de iniciar la primera concesión.
