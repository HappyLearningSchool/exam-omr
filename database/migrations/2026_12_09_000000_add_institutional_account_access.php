<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE institutional_permission_grants
            ADD COLUMN is_initial BOOLEAN NOT NULL DEFAULT FALSE
            CONSTRAINT institutional_initial_grant_permission CHECK (NOT is_initial OR permission = 'teacher-links.manage')");
        DB::statement('CREATE UNIQUE INDEX institutional_initial_grant_unique ON institutional_permission_grants (institution_id) WHERE is_initial');

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('access_status', ['pending', 'active', 'suspended', 'revoked'])->default('pending');
        });

        Schema::create('institutional_account_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('operation', 20);
            $table->string('previous_status', 16);
            $table->string('resulting_status', 16);
            $table->string('approver_reference', 200);
            $table->string('custodian_reference', 200);
            $table->string('approval_reference', 200);
            $table->string('reason', 500);
            $table->timestampTz('occurred_at');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            // Strip ACLs copied at creation, including grants to intermediary roles.
            DB::unprepared(<<<'SQL'
                DO $audit_acl$
                DECLARE
                    target record;
                    principal record;
                    unsafe record;
                    missing_roles text;
                BEGIN
                    SELECT string_agg(r, ', ' ORDER BY r) INTO missing_roles
                    FROM unnest(ARRAY['exam_omr_runtime', 'exam_omr_admin']) AS r
                    WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = r);
                    IF missing_roles IS NOT NULL THEN
                        RAISE EXCEPTION 'Roles institucionales requeridos no existen: %', missing_roles;
                    END IF;

                    FOR target IN
                        SELECT oid, relowner, relacl, relkind
                        FROM pg_catalog.pg_class
                        WHERE oid IN ('institutional_account_audits'::regclass,
                            pg_get_serial_sequence('institutional_account_audits', 'id')::regclass)
                    LOOP
                        FOR principal IN
                            SELECT DISTINCT acl.grantee, roles.rolname
                            FROM aclexplode(target.relacl) acl
                            LEFT JOIN pg_roles roles ON roles.oid = acl.grantee
                            WHERE acl.grantee <> target.relowner
                        LOOP
                            EXECUTE format('REVOKE ALL ON %s %s FROM %s CASCADE',
                                CASE WHEN target.relkind = 'S' THEN 'SEQUENCE' ELSE 'TABLE' END,
                                target.oid::regclass,
                                CASE WHEN principal.grantee = 0 THEN 'PUBLIC' ELSE quote_ident(principal.rolname) END);
                        END LOOP;
                    END LOOP;

                    -- An inherited role can act as grantor without being a SET ROLE target.
                    WITH RECURSIVE reachable(origin, oid) AS (
                        SELECT oid, oid FROM pg_roles WHERE rolname IN ('exam_omr_runtime', 'exam_omr_admin')
                        UNION
                        SELECT reachable.origin, candidate.oid
                        FROM reachable
                        JOIN pg_roles candidate ON pg_has_role(reachable.oid, candidate.oid, 'SET')
                            OR EXISTS (
                                SELECT FROM pg_auth_members membership
                                WHERE membership.roleid = candidate.oid
                                  AND membership.admin_option
                                  AND pg_has_role(reachable.oid, membership.member, 'USAGE')
                            )
                    )
                    SELECT source.rolname AS source_role, r.rolname AS reachable_role INTO unsafe
                        FROM reachable
                        JOIN pg_roles source ON source.oid = reachable.origin
                        JOIN pg_roles r ON r.oid = reachable.oid
                        CROSS JOIN pg_class audit
                        JOIN pg_namespace namespace ON namespace.oid = audit.relnamespace
                        JOIN pg_class sequence ON sequence.oid = pg_get_serial_sequence('institutional_account_audits', 'id')::regclass
                        WHERE audit.oid = 'institutional_account_audits'::regclass
                          AND (
                              r.rolsuper OR r.rolcreaterole
                              OR pg_has_role(r.oid, audit.relowner, 'USAGE')
                              OR pg_has_role(r.oid, sequence.relowner, 'USAGE')
                              OR pg_has_role(r.oid, namespace.nspowner, 'USAGE')
                              OR has_any_column_privilege(r.oid, audit.oid, 'INSERT, UPDATE')
                              OR has_table_privilege(r.oid, audit.oid, 'DELETE, TRUNCATE')
                              OR has_sequence_privilege(r.oid, sequence.oid, 'USAGE, UPDATE')
                          )
                        LIMIT 1;
                    IF FOUND THEN
                        RAISE EXCEPTION 'Autoridad de escritura directa, heredada o asumible sobre la auditoría y su secuencia: % puede obtener permisos mediante %',
                            unsafe.source_role, unsafe.reachable_role;
                    END IF;
                END;
                $audit_acl$;
                SQL);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('LOCK TABLE institutions, users, institutional_permission_grants, institutional_account_audits IN ACCESS EXCLUSIVE MODE');
        }
        if (DB::table('institutional_account_audits')->exists()
            || DB::table('users')->where('access_status', '<>', 'pending')->exists()
            || DB::table('institutional_permission_grants')->exists()) {
            throw new RuntimeException('La reversión requiere preservar estados, concesiones y auditoría institucional.');
        }

        Schema::dropIfExists('institutional_account_audits');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('access_status'));
        DB::statement('DROP INDEX institutional_initial_grant_unique');
        Schema::table('institutional_permission_grants', fn (Blueprint $table) => $table->dropColumn('is_initial'));
    }
};
