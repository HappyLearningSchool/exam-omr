\set ON_ERROR_STOP on
BEGIN;
DO $guard$
BEGIN
    IF current_database() NOT IN ('exam_omr', 'exam_omr_restore')
       OR host(inet_server_addr()) IS DISTINCT FROM '127.0.0.1'
       OR inet_server_port() IS DISTINCT FROM 5432
       OR current_user <> 'exam_omr' THEN
        RAISE EXCEPTION 'Conexión fuera del entorno local autorizado';
    END IF;
    EXECUTE format('GRANT CONNECT ON DATABASE %I TO exam_omr_admin', current_database());
END;
$guard$;

GRANT USAGE ON SCHEMA public TO exam_omr_admin;
GRANT SELECT ON public.users, public.institutions, public.teacher_links TO exam_omr_admin;
GRANT INSERT ON public.teacher_links, public.teacher_link_audits TO exam_omr_admin;
GRANT UPDATE (revoked_at, updated_at) ON public.teacher_links TO exam_omr_admin;
GRANT USAGE ON SEQUENCE public.teacher_links_id_seq, public.teacher_link_audits_id_seq TO exam_omr_admin;
REVOKE ALL ON FUNCTION public.lock_teacher_link_grant(bigint, bigint, text),
    public.lock_active_teacher_link(bigint, bigint) FROM PUBLIC, exam_omr_runtime, exam_omr_admin;
GRANT EXECUTE ON FUNCTION public.lock_teacher_link_grant(bigint, bigint, text) TO exam_omr_admin;
GRANT EXECUTE ON FUNCTION public.lock_active_teacher_link(bigint, bigint) TO exam_omr_runtime;

REVOKE INSERT, UPDATE, DELETE, TRUNCATE ON public.teacher_links, public.teacher_link_audits FROM exam_omr_runtime;
REVOKE UPDATE (revoked_at, updated_at) ON public.teacher_links FROM exam_omr_runtime;
REVOKE UPDATE (id) ON public.institutional_permission_grants FROM exam_omr_runtime;
REVOKE ALL ON SEQUENCE public.teacher_links_id_seq, public.teacher_link_audits_id_seq FROM exam_omr_runtime;
REVOKE UPDATE ON public.users FROM PUBLIC, exam_omr_runtime, exam_omr_admin;
REVOKE UPDATE (password, updated_at, remember_token) ON public.users FROM PUBLIC, exam_omr_runtime, exam_omr_admin;
COMMIT;
