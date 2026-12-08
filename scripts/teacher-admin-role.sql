\set ON_ERROR_STOP on
DO $role$
BEGIN
    IF current_database() <> 'exam_omr'
       OR host(inet_server_addr()) IS DISTINCT FROM '127.0.0.1'
       OR inet_server_port() IS DISTINCT FROM 5432
       OR current_user <> 'exam_omr' THEN
        RAISE EXCEPTION 'Conexión fuera del entorno local autorizado';
    END IF;

    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'exam_omr_admin') THEN
        CREATE ROLE exam_omr_admin LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;
    END IF;

    IF EXISTS (
        SELECT FROM pg_roles WHERE rolname = 'exam_omr_admin'
        AND (NOT rolcanlogin OR rolsuper OR rolcreatedb OR rolcreaterole OR rolreplication OR rolbypassrls)
    ) OR EXISTS (
        SELECT FROM pg_auth_members WHERE member = 'exam_omr_admin'::regrole
    ) THEN
        RAISE EXCEPTION 'El rol administrativo necesita revisión manual';
    END IF;
END;
$role$;
