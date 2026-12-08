-- Run only inside the transaction of a custodial entry point.
DO $guard$
BEGIN
    IF current_database() NOT IN ('exam_omr', 'exam_omr_restore')
       OR host(inet_server_addr()) IS DISTINCT FROM '127.0.0.1'
       OR inet_server_port() IS DISTINCT FROM 5432
       OR current_user <> 'exam_omr' THEN
        RAISE EXCEPTION 'Conexión fuera del entorno local autorizado';
    END IF;
END;
$guard$;

-- Prevent concurrent writes between the token check and the ACL change.
LOCK TABLE public.users IN SHARE ROW EXCLUSIVE MODE;

DO $preflight$
DECLARE
    inherited_chains text;
BEGIN
    IF EXISTS (SELECT FROM public.users WHERE nullif(remember_token, '') IS NOT NULL) THEN
        RAISE EXCEPTION 'Existen tokens heredados. Se requiere autorización para invalidarlos';
    END IF;

    IF (SELECT count(*) FROM pg_roles WHERE rolname IN ('exam_omr_runtime', 'exam_omr_admin')) <> 2 THEN
        RAISE EXCEPTION 'Faltan los roles requeridos exam_omr_runtime o exam_omr_admin';
    END IF;

    IF EXISTS (
        SELECT FROM pg_roles r
        WHERE r.rolname IN ('exam_omr_runtime', 'exam_omr_admin')
          AND (r.rolsuper OR r.rolcreaterole OR r.rolcreatedb OR r.rolreplication OR r.rolbypassrls
               OR r.oid IN (
                   SELECT relowner FROM pg_class WHERE oid = 'public.users'::regclass
                   UNION ALL SELECT datdba FROM pg_database WHERE datname = current_database()
               ))
    ) THEN
        RAISE EXCEPTION 'Revisar la propiedad y los atributos de exam_omr_runtime y exam_omr_admin';
    END IF;

    -- Detect direct and transitive role memberships while guarding against cycles.
    WITH RECURSIVE role_chains (role_oid, visited, chain) AS (
        SELECT r.oid, ARRAY[r.oid], r.rolname::text
        FROM pg_roles r
        WHERE r.rolname IN ('exam_omr_runtime', 'exam_omr_admin')
        UNION ALL
        SELECT parent.oid, rc.visited || parent.oid, rc.chain || ' -> ' || parent.rolname
        FROM role_chains rc
        JOIN pg_auth_members m ON m.member = rc.role_oid
        JOIN pg_roles parent ON parent.oid = m.roleid
        WHERE NOT (parent.oid = ANY(rc.visited))
    )
    SELECT string_agg(chain, '; ' ORDER BY chain)
    INTO inherited_chains
    FROM role_chains rc
    WHERE cardinality(rc.visited) > 1
      AND NOT EXISTS (
          SELECT FROM pg_auth_members next_m
          WHERE next_m.member = rc.role_oid
            AND NOT (next_m.roleid = ANY(rc.visited))
      );

    IF inherited_chains IS NOT NULL THEN
        RAISE EXCEPTION 'Membresías heredadas detectadas en runtime o admin: %', inherited_chains;
    END IF;
END;
$preflight$;

-- Explicit default-deny policy across table and every non-dropped column of public.users.
REVOKE INSERT, UPDATE, DELETE, TRUNCATE ON public.users FROM PUBLIC, exam_omr_runtime, exam_omr_admin;

DO $revoke_columns$
DECLARE
    col record;
BEGIN
    FOR col IN
        SELECT attname
        FROM pg_attribute
        WHERE attrelid = 'public.users'::regclass
          AND attnum > 0
          AND NOT attisdropped
        ORDER BY attnum
    LOOP
        EXECUTE format(
            'REVOKE INSERT (%I), UPDATE (%I) ON public.users FROM PUBLIC, exam_omr_runtime, exam_omr_admin',
            col.attname,
            col.attname
        );
    END LOOP;
END;
$revoke_columns$;

GRANT INSERT (name, email, password, created_at, updated_at) ON public.users TO exam_omr_runtime;

DO $verify$
DECLARE
    allowed_insert_columns constant text[] := ARRAY['name', 'email', 'password', 'created_at', 'updated_at'];
    residual_privileges text;
    missing_privileges text;
BEGIN
    WITH table_issues AS (
        SELECT format('%s.%s(tabla)', r.rolname, priv) AS issue
        FROM pg_roles r
        CROSS JOIN unnest(ARRAY['INSERT', 'UPDATE', 'DELETE', 'TRUNCATE']) AS priv
        WHERE r.rolname IN ('exam_omr_runtime', 'exam_omr_admin')
          AND has_table_privilege(r.oid, 'public.users', priv)
    ),
    public_table_issues AS (
        SELECT format('PUBLIC.%s(tabla)', a.privilege_type) AS issue
        FROM pg_class c
        CROSS JOIN lateral aclexplode(coalesce(c.relacl, acldefault('r', c.relowner))) a
        WHERE c.oid = 'public.users'::regclass
          AND a.grantee = 0
          AND a.privilege_type IN ('INSERT', 'UPDATE', 'DELETE', 'TRUNCATE')
    ),
    column_issues AS (
        SELECT format('%s.%s(%I)', r.rolname, priv, col.attname) AS issue
        FROM pg_roles r
        CROSS JOIN pg_attribute col
        CROSS JOIN unnest(ARRAY['INSERT', 'UPDATE']) AS priv
        WHERE r.rolname IN ('exam_omr_runtime', 'exam_omr_admin')
          AND col.attrelid = 'public.users'::regclass
          AND col.attnum > 0
          AND NOT col.attisdropped
          AND has_column_privilege(r.oid, 'public.users', col.attname, priv)
          AND NOT (
              r.rolname = 'exam_omr_runtime'
              AND priv = 'INSERT'
              AND col.attname = ANY(allowed_insert_columns)
          )
    ),
    public_column_issues AS (
        SELECT format('PUBLIC.%s(%I)', a.privilege_type, col.attname) AS issue
        FROM pg_attribute col
        CROSS JOIN lateral aclexplode(col.attacl) a
        WHERE col.attrelid = 'public.users'::regclass
          AND col.attnum > 0
          AND NOT col.attisdropped
          AND col.attacl IS NOT NULL
          AND a.grantee = 0
          AND a.privilege_type IN ('INSERT', 'UPDATE')
    )
    SELECT string_agg(issue, ', ' ORDER BY issue)
    INTO residual_privileges
    FROM (
        SELECT issue FROM table_issues
        UNION ALL SELECT issue FROM public_table_issues
        UNION ALL SELECT issue FROM column_issues
        UNION ALL SELECT issue FROM public_column_issues
    ) all_issues;

    IF residual_privileges IS NOT NULL
       OR has_any_column_privilege('exam_omr_admin', 'public.users', 'INSERT')
       OR has_any_column_privilege('exam_omr_admin', 'public.users', 'UPDATE')
       OR has_any_column_privilege('exam_omr_runtime', 'public.users', 'UPDATE') THEN
        RAISE EXCEPTION 'Privilegios efectivos residuales en public.users: %',
            coalesce(residual_privileges, 'privilegio residual detectado');
    END IF;

    WITH missing_select AS (
        SELECT format('%s.SELECT(tabla)', r.rolname) AS issue
        FROM pg_roles r
        WHERE r.rolname IN ('exam_omr_runtime', 'exam_omr_admin')
          AND NOT has_table_privilege(r.oid, 'public.users', 'SELECT')
    ),
    missing_insert AS (
        SELECT format('exam_omr_runtime.INSERT(%I)', c.column_name) AS issue
        FROM unnest(allowed_insert_columns) AS c(column_name)
        WHERE NOT coalesce((
            SELECT has_column_privilege('exam_omr_runtime', 'public.users', col.attname, 'INSERT')
            FROM pg_attribute col
            WHERE col.attrelid = 'public.users'::regclass
              AND col.attnum > 0
              AND NOT col.attisdropped
              AND col.attname = c.column_name
        ), false)
    )
    SELECT string_agg(issue, ', ' ORDER BY issue)
    INTO missing_privileges
    FROM (
        SELECT issue FROM missing_select
        UNION ALL SELECT issue FROM missing_insert
    ) all_missing;

    IF missing_privileges IS NOT NULL THEN
        RAISE EXCEPTION 'Faltan privilegios requeridos en public.users: %', missing_privileges;
    END IF;
END;
$verify$;
