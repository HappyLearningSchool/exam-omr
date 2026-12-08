<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql') {
            return;
        }

        $schema = $db->getQueryGrammar()->wrap($db->scalar('select current_schema()'));
        $db->unprepared(<<<SQL
            CREATE FUNCTION {$schema}.lock_active_teacher_link(institution bigint, account bigint)
            RETURNS bigint LANGUAGE sql SECURITY DEFINER SET search_path = pg_catalog AS \$body\$
                SELECT id FROM {$schema}.teacher_links
                WHERE institution_id = institution AND user_id = account
                    AND verified_at IS NOT NULL AND revoked_at IS NULL
                FOR UPDATE
            \$body\$;
            REVOKE ALL ON FUNCTION {$schema}.lock_active_teacher_link(bigint, bigint) FROM PUBLIC;

            CREATE FUNCTION {$schema}.lock_teacher_link_grant(institution bigint, account bigint, capability text)
            RETURNS boolean LANGUAGE sql SECURITY DEFINER SET search_path = pg_catalog AS \$body\$
                SELECT COALESCE((
                    SELECT true FROM {$schema}.institutional_permission_grants
                    WHERE institution_id = institution AND user_id = account
                        AND permission = capability AND revoked_at IS NULL
                    FOR UPDATE
                ), false)
            \$body\$;
            REVOKE ALL ON FUNCTION {$schema}.lock_teacher_link_grant(bigint, bigint, text) FROM PUBLIC;
            SQL);
    }

    public function down(): void
    {
        $db = DB::connection();
        if ($db->getDriverName() === 'pgsql') {
            $schema = $db->getQueryGrammar()->wrap($db->scalar('select current_schema()'));
            $db->unprepared("DROP FUNCTION {$schema}.lock_teacher_link_grant(bigint, bigint, text); DROP FUNCTION {$schema}.lock_active_teacher_link(bigint, bigint);");
        }
    }
};
