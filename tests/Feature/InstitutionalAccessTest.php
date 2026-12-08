<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\InstitutionalAccess\Institution;
use App\Modules\InstitutionalAccess\LocalPasswordCustody;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Support\PostgresAuditSchema;
use Tests\TestCase;

final class InstitutionalAccessTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private refreshSqliteDatabase;
    }

    public function refreshDatabase(): void
    {
        $url = getenv('OMR_PG_AUDIT_URL');
        if ($url) {
            PostgresAuditSchema::open($url, $this->beforeApplicationDestroyed(...));

            return;
        }

        $this->refreshSqliteDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'cuaderno.institution_code' => 'fixture']);
    }

    public function test_domain_and_status_are_checked_before_accepting_a_session(): void
    {
        $user = User::factory()->institutional()->create();
        $this->postJson('/login', ['email' => '  '.strtoupper($user->email).'  ', 'password' => 'password'])
            ->assertNoContent();
        $this->assertAuthenticatedAs($user);
        DB::table('users')->where('id', $user->id)->update(['access_status' => 'suspended']);
        auth()->forgetGuards();
        $this->getJson('/academic/assignments')->assertForbidden();

        foreach (['fixture@otherhappylearningschool.net', 'fixture@happylearningschool.net.example.test'] as $email) {
            $this->postJson('/login', ['email' => $email, 'password' => 'password'])->assertUnprocessable();
            $this->artisan('exam-omr:create-user', ['email' => $email, 'name' => 'Fixture'])
                ->expectsQuestion('Contraseña', 'fixture-password')
                ->expectsQuestion('Repite la contraseña', 'fixture-password')
                ->assertFailed();
        }
        $this->postJson('/register')->assertNotFound();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_only_custody_can_bootstrap_and_revocation_preserves_the_audit(): void
    {
        Institution::create(['code' => 'fixture', 'name' => 'Fixture']);
        $user = User::factory()->institutional()->create(['access_status' => 'pending']);
        $this->artisan('exam-omr:authorize-account', ['user_id' => $user->id, 'operation' => 'bootstrap-admin'])->assertFailed();

        $this->mock(LocalPasswordCustody::class)->shouldReceive('allows')->andReturnTrue();
        $this->operation($user, 'bootstrap-admin')->assertSuccessful();
        $this->assertSame('active', $user->fresh()->access_status);
        $this->assertDatabaseHas('institutional_permission_grants', ['user_id' => $user->id, 'permission' => 'teacher-links.manage']);
        $this->assertDatabaseHas('institutional_account_audits', ['user_id' => $user->id, 'operation' => 'bootstrap-admin', 'approval_reference' => 'approval-fixture']);
        $this->operation($user, 'bootstrap-admin')->assertFailed();
        $this->operation($user, 'suspend')->assertSuccessful();
        $this->operation($user, 'activate')->assertSuccessful();
        $this->operation($user, 'revoke')->assertSuccessful();
        $this->operation($user, 'activate')->assertFailed();
        $this->assertNotNull(DB::table('institutional_permission_grants')->value('revoked_at'));
        $this->assertDatabaseCount('institutional_account_audits', 4);
    }

    public function test_failure_to_record_evidence_rolls_back_the_grant_and_activation(): void
    {
        Institution::create(['code' => 'fixture', 'name' => 'Fixture']);
        $user = User::factory()->institutional()->create(['access_status' => 'pending']);
        $this->mock(LocalPasswordCustody::class)->shouldReceive('allows')->andReturnTrue();
        Schema::drop('institutional_account_audits');

        $this->operation($user, 'bootstrap-admin')->assertFailed();
        $this->assertSame('pending', $user->fresh()->access_status);
        $this->assertDatabaseCount('institutional_permission_grants', 0);
    }

    private function operation(User $user, string $operation)
    {
        return $this->artisan('exam-omr:authorize-account', ['user_id' => $user->id, 'operation' => $operation])
            ->expectsQuestion('Referencia del aprobador institucional', 'approver-fixture')
            ->expectsQuestion('Referencia del custodio independiente', 'custody-fixture')
            ->expectsQuestion('Referencia de autorización y verificación de identidad', 'approval-fixture')
            ->expectsQuestion('Motivo autorizado', 'fixture');
    }

    public function test_migration_enforces_states_and_can_reverse_empty_schema(): void
    {
        $user = User::factory()->create();
        $this->assertSame('pending', $user->fresh()->access_status);
        foreach (['active', 'suspended', 'revoked', 'pending'] as $state) {
            DB::table('users')->where('id', $user->id)->update(['access_status' => $state]);
            $this->assertSame($state, $user->fresh()->access_status);
        }
        try {
            DB::transaction(fn () => DB::table('users')->where('id', $user->id)->update(['access_status' => 'unknown']));
            $this->fail('The database accepted an unknown state.');
        } catch (QueryException) {
            $this->assertSame('pending', $user->fresh()->access_status);
        }
        $migration = require database_path('migrations/2026_12_09_000000_add_institutional_account_access.php');
        DB::transaction(function () use ($migration): void {
            $migration->down();
            $this->assertFalse(Schema::hasTable('institutional_account_audits'));
            $this->assertFalse(Schema::hasColumn('users', 'access_status'));
            $migration->up();
        });
    }

    public function test_migration_preserves_history_and_existing_grants(): void
    {
        $institution = Institution::create(['code' => 'fixture', 'name' => 'Fixture']);
        $user = User::factory()->institutional()->create(['access_status' => 'pending']);
        $migration = require database_path('migrations/2026_12_09_000000_add_institutional_account_access.php');
        $grant = DB::table('institutional_permission_grants')->insertGetId([
            'institution_id' => $institution->id, 'user_id' => $user->id,
            'permission' => 'teacher-links.manage', 'approval_reference' => 'fixture', 'granted_at' => now(),
        ]);
        $this->assertRollbackBlocked($migration);
        $this->assertDatabaseHas('institutional_permission_grants', ['id' => $grant]);
        DB::table('institutional_permission_grants')->where('id', $grant)->delete();
        $this->mock(LocalPasswordCustody::class)->shouldReceive('allows')->andReturnTrue();
        $this->operation($user, 'activate')->assertSuccessful();
        DB::table('users')->where('id', $user->id)->update(['access_status' => 'pending']);
        $this->assertRollbackBlocked($migration);
        $this->assertDatabaseCount('institutional_account_audits', 1);
    }

    private function assertRollbackBlocked(object $migration): void
    {
        try {
            DB::transaction(fn () => $migration->down());
            $this->fail('Rollback unexpectedly succeeded.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('preservar estados', $error->getMessage());
        }
        $this->assertTrue(Schema::hasColumn('users', 'access_status'));
        $this->assertTrue(Schema::hasTable('institutional_account_audits'));
    }

    public function test_migration_requires_institutional_roles(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires disposable PostgreSQL.');
        }
        $schema = DB::scalar('select current_schema()');
        PostgresAuditSchema::verify($schema);
        $migration = require database_path('migrations/2026_12_09_000000_add_institutional_account_access.php');
        DB::beginTransaction();
        try {
            $migration->down();
            DB::unprepared('DROP ROLE IF EXISTS exam_omr_runtime, exam_omr_admin');

            // Both roles missing — guard names both and leaves no partial schema state.
            try {
                DB::transaction(fn () => $migration->up());
                $this->fail('Migration accepted missing institutional roles.');
            } catch (QueryException $error) {
                $this->assertSame('P0001', $error->errorInfo[0]);
                $this->assertStringContainsString('no existen', $error->getMessage());
                $this->assertStringContainsString('exam_omr_admin', $error->getMessage());
                $this->assertStringContainsString('exam_omr_runtime', $error->getMessage());
                $this->assertFalse(Schema::hasTable('institutional_account_audits'));
                $this->assertFalse(Schema::hasColumn('users', 'access_status'));
            }

            // Single missing role — guard names only the absent one.
            DB::unprepared('CREATE ROLE exam_omr_runtime NOLOGIN');
            try {
                DB::transaction(fn () => $migration->up());
                $this->fail('Migration accepted with exam_omr_admin missing.');
            } catch (QueryException $error) {
                $this->assertSame('P0001', $error->errorInfo[0]);
                $this->assertStringContainsString('no existen', $error->getMessage());
                $this->assertStringContainsString('exam_omr_admin', $error->getMessage());
                $this->assertFalse(Schema::hasTable('institutional_account_audits'));
                $this->assertFalse(Schema::hasColumn('users', 'access_status'));
            }
        } finally {
            DB::rollBack();
        }
    }

    public static function bootstrapRaces(): array
    {
        return [
            'read committed different accounts' => ['READ COMMITTED', false],
            'repeatable read different accounts' => ['REPEATABLE READ', false],
            'read committed same account' => ['READ COMMITTED', true],
            'repeatable read same account' => ['REPEATABLE READ', true],
        ];
    }

    #[DataProvider('bootstrapRaces')]
    public function test_postgres_serializes_bootstrap(string $isolation, bool $sameAccount): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires disposable PostgreSQL.');
        }
        $schema = DB::scalar('select current_schema()');
        PostgresAuditSchema::verify($schema);
        $institution = Institution::create(['code' => 'fixture', 'name' => 'Fixture']);
        $accounts = User::factory()->institutional()->count(2)->create(['access_status' => 'pending']);
        $beneficiaries = $sameAccount ? [$accounts[0], $accounts[0]] : $accounts->all();
        $workers = [];
        try {
            DB::transaction(function () use ($schema, $institution, $beneficiaries, $isolation, &$workers): void {
                Institution::whereKey($institution->id)->lockForUpdate()->firstOrFail();
                foreach ($beneficiaries as $account) {
                    $process = new Process([PHP_BINARY, base_path('tests/Support/pgsql-account-bootstrap.php'), (string) $account->id, $schema, $isolation, 'bootstrap-admin', 'fixture'], base_path(), ['APP_ENV' => 'testing'], timeout: 20);
                    $process->start();
                    $workers[] = $process;
                }
                $deadline = microtime(true) + 12;
                do {
                    DB::statement('select pg_stat_clear_snapshot()');
                    $waiting = (int) DB::scalar("select count(*) from pg_stat_activity where application_name = ? and wait_event_type = 'Lock' and query like '%institutions%for update%'", [$schema]);
                    if ($waiting === 2) {
                        break;
                    }
                    usleep(20_000);
                } while (microtime(true) < $deadline);
                $this->assertSame(2, $waiting);
            });
            $results = array_map(fn (Process $worker) => $worker->wait(), $workers);
            foreach ($workers as $index => $worker) {
                if ($results[$index] === 1) {
                    $this->assertMatchesRegularExpression('/No se completó|no cumplen las condiciones/', $worker->getOutput());
                }
            }
            sort($results);
            $this->assertSame([0, 1], $results);
            $this->assertDatabaseCount('institutional_permission_grants', 1);
            $this->assertDatabaseHas('institutional_permission_grants', ['is_initial' => true]);
            $this->assertDatabaseCount('institutional_account_audits', 1);
            $active = DB::table('users')->where('access_status', 'active')->sole()->id;
            $this->assertEquals($active, DB::table('institutional_permission_grants')->value('user_id'));
            $this->assertEquals($active, DB::table('institutional_account_audits')->value('user_id'));
            DB::table('institutional_permission_grants')->insert([
                'institution_id' => $institution->id, 'user_id' => $active, 'permission' => 'fixture.other',
                'approval_reference' => 'ordinary-fixture', 'granted_at' => now(),
            ]);
            $this->assertDatabaseCount('institutional_permission_grants', 2);
            $this->assertSame(1, DB::table('institutional_permission_grants')->where('is_initial', true)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker instanceof Process) {
                    $worker->stop();
                }
            }
        }
    }

    public function test_postgres_audit_acl_removes_public_and_inherited_default_grants(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires disposable PostgreSQL.');
        }
        $schema = DB::scalar('select current_schema()');
        PostgresAuditSchema::verify($schema);
        $migration = require database_path('migrations/2026_12_09_000000_add_institutional_account_access.php');
        DB::beginTransaction();
        try {
            $migration->down();
            DB::unprepared("DROP ROLE IF EXISTS exam_omr_runtime, exam_omr_admin;
                CREATE ROLE exam_omr_runtime NOLOGIN; CREATE ROLE exam_omr_admin NOLOGIN; CREATE ROLE exam_omr_migrator NOLOGIN;
                CREATE ROLE audit_writer NOLOGIN; CREATE ROLE audit_intermediary NOLOGIN; CREATE ROLE audit_admin_writer NOLOGIN;
                GRANT audit_writer TO audit_intermediary WITH INHERIT TRUE, SET FALSE;
                GRANT audit_intermediary TO exam_omr_runtime WITH INHERIT FALSE, SET TRUE;
                GRANT audit_writer TO exam_omr_runtime WITH INHERIT TRUE, SET FALSE;
                GRANT audit_admin_writer TO exam_omr_admin WITH INHERIT FALSE, SET TRUE;
                GRANT USAGE ON SCHEMA \"$schema\" TO exam_omr_runtime, exam_omr_admin;
                GRANT USAGE, CREATE ON SCHEMA \"$schema\" TO exam_omr_migrator;
                ALTER TABLE users OWNER TO exam_omr_migrator;
                ALTER TABLE institutions OWNER TO exam_omr_migrator;
                ALTER TABLE institutional_permission_grants OWNER TO exam_omr_migrator;
                ALTER DEFAULT PRIVILEGES FOR ROLE exam_omr_migrator IN SCHEMA \"$schema\"
                GRANT INSERT ON TABLES TO audit_writer;
                ALTER DEFAULT PRIVILEGES FOR ROLE exam_omr_migrator IN SCHEMA \"$schema\"
                GRANT UPDATE, DELETE, TRUNCATE ON TABLES TO audit_admin_writer;
                ALTER DEFAULT PRIVILEGES FOR ROLE exam_omr_migrator IN SCHEMA \"$schema\" GRANT DELETE ON TABLES TO PUBLIC;
                ALTER DEFAULT PRIVILEGES FOR ROLE exam_omr_migrator IN SCHEMA \"$schema\"
                GRANT USAGE, UPDATE ON SEQUENCES TO PUBLIC, audit_writer, audit_admin_writer;");
            DB::statement('SET LOCAL ROLE exam_omr_migrator');
            DB::statement('CREATE TABLE acl_control (id bigserial)');
            foreach (['exam_omr_runtime', 'audit_intermediary'] as $role) {
                $this->assertTrue(DB::scalar('select has_table_privilege(?, ?, ?)', [$role, "$schema.acl_control", 'INSERT']));
            }
            foreach (['UPDATE', 'DELETE', 'TRUNCATE'] as $privilege) {
                $this->assertTrue(DB::scalar('select has_table_privilege(?, ?, ?)', ['audit_admin_writer', "$schema.acl_control", $privilege]));
            }
            $this->assertTrue(DB::scalar('select has_sequence_privilege(?, ?, ?)', ['audit_intermediary', "$schema.acl_control_id_seq", 'UPDATE']));
            $this->assertTrue(DB::scalar("select pg_has_role('exam_omr_runtime', 'audit_intermediary', 'SET')"));
            $this->assertFalse(DB::scalar("select pg_has_role('exam_omr_runtime', 'audit_intermediary', 'USAGE')"));
            $this->assertTrue(DB::scalar("select pg_has_role('exam_omr_runtime', 'audit_writer', 'USAGE')"));
            $this->assertFalse(DB::scalar("select pg_has_role('exam_omr_runtime', 'audit_writer', 'SET')"));
            $migration->up();
            foreach (['exam_omr_runtime', 'exam_omr_admin', 'audit_intermediary', 'audit_writer', 'audit_admin_writer'] as $role) {
                foreach (['INSERT', 'UPDATE', 'DELETE', 'TRUNCATE'] as $privilege) {
                    $this->assertFalse(DB::scalar('select has_table_privilege(?, ?, ?)', [$role, "$schema.institutional_account_audits", $privilege]));
                }
                $this->assertFalse(DB::scalar('select has_sequence_privilege(?, ?, ?)', [$role, "$schema.institutional_account_audits_id_seq", 'USAGE, UPDATE']));
            }
            $this->assertSame(0, (int) DB::scalar("select count(*) from pg_class cross join lateral aclexplode(relacl) where oid = 'institutional_account_audits'::regclass and grantee = 0"));
            DB::statement('ALTER TABLE institutional_account_audits ADD COLUMN fixture_probe text');
            $this->assertSame('exam_omr_migrator', DB::scalar('select current_user'));

            DB::statement('RESET ROLE');
            $migration->down();
            DB::statement('GRANT exam_omr_migrator TO audit_writer WITH INHERIT TRUE, SET FALSE');
            DB::statement('REVOKE audit_writer FROM exam_omr_runtime');
            DB::statement('CREATE ROLE audit_alternative NOLOGIN');
            DB::statement('GRANT audit_alternative TO exam_omr_runtime WITH INHERIT FALSE, SET TRUE');
            DB::statement('GRANT audit_intermediary TO audit_alternative WITH INHERIT FALSE, SET TRUE');
            $this->assertFalse(DB::scalar("select pg_has_role('exam_omr_runtime', 'exam_omr_migrator', 'SET, USAGE')"));
            $this->assertTrue(DB::scalar("select pg_has_role('audit_intermediary', 'exam_omr_migrator', 'USAGE')"));
            DB::statement('SET LOCAL ROLE exam_omr_migrator');
            try {
                DB::transaction(fn () => $migration->up());
                $this->fail('The migration accepted a role that can recover ownership privileges.');
            } catch (QueryException $error) {
                $this->assertStringContainsString('heredada o asumible', $error->getMessage());
                $this->assertFalse(Schema::hasTable('institutional_account_audits'));
                $this->assertFalse(Schema::hasColumn('institutional_permission_grants', 'is_initial'));
            }
        } finally {
            DB::rollBack();
        }
    }

    public static function membershipAuthorities(): array
    {
        return [
            'direct authority over owner' => [
                'GRANT exam_omr_migrator TO exam_omr_runtime WITH ADMIN TRUE, INHERIT FALSE, SET FALSE;',
                true, false,
            ],
            'inherited authority over owner without set' => [
                'GRANT audit_authority TO exam_omr_runtime WITH INHERIT TRUE, SET FALSE;
                 GRANT exam_omr_migrator TO audit_authority WITH ADMIN TRUE, INHERIT FALSE, SET FALSE;',
                true, true,
            ],
            'alternative set route reaches transitive inherited authority' => [
                'GRANT audit_safe TO exam_omr_runtime WITH INHERIT FALSE, SET TRUE;
                 GRANT audit_bridge TO exam_omr_runtime WITH INHERIT FALSE, SET TRUE;
                 GRANT audit_authority TO audit_bridge WITH INHERIT TRUE, SET FALSE;
                 GRANT audit_delegate TO audit_authority WITH ADMIN TRUE, INHERIT FALSE, SET FALSE;
                 GRANT exam_omr_migrator TO audit_delegate WITH ADMIN TRUE, INHERIT FALSE, SET FALSE;',
                true, false,
            ],
            'administration reaches a role with write permissions' => [
                'GRANT audit_authority TO exam_omr_admin WITH INHERIT TRUE, SET FALSE;
                 GRANT pg_write_all_data TO audit_authority WITH ADMIN TRUE, INHERIT FALSE, SET FALSE;',
                true, false,
            ],
            'direct authority over benign role' => [
                'GRANT audit_safe TO exam_omr_runtime WITH ADMIN TRUE, INHERIT FALSE, SET FALSE;',
                false, false,
            ],
            'membership without set or inherit cannot use authority' => [
                'GRANT audit_authority TO exam_omr_runtime WITH INHERIT FALSE, SET FALSE;
                 GRANT exam_omr_migrator TO audit_authority WITH ADMIN TRUE, INHERIT FALSE, SET FALSE;',
                false, false,
            ],
        ];
    }

    #[DataProvider('membershipAuthorities')]
    public function test_postgres_checks_membership_grant_authority(string $memberships, bool $mustAbort, bool $proveGrant): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires disposable PostgreSQL.');
        }
        $schema = DB::scalar('select current_schema()');
        PostgresAuditSchema::verify($schema);
        $migration = require database_path('migrations/2026_12_09_000000_add_institutional_account_access.php');
        DB::beginTransaction();
        try {
            $migration->down();
            DB::unprepared("DROP ROLE IF EXISTS exam_omr_runtime, exam_omr_admin;
                CREATE ROLE exam_omr_runtime NOLOGIN; CREATE ROLE exam_omr_admin NOLOGIN; CREATE ROLE exam_omr_migrator NOLOGIN;
                CREATE ROLE audit_safe NOLOGIN; CREATE ROLE audit_bridge NOLOGIN;
                CREATE ROLE audit_authority NOLOGIN; CREATE ROLE audit_delegate NOLOGIN;
                GRANT USAGE, CREATE ON SCHEMA \"$schema\" TO exam_omr_migrator;
                ALTER TABLE users OWNER TO exam_omr_migrator;
                ALTER TABLE institutions OWNER TO exam_omr_migrator;
                ALTER TABLE institutional_permission_grants OWNER TO exam_omr_migrator;
                $memberships");
            if ($proveGrant) {
                DB::statement('SET LOCAL ROLE exam_omr_migrator');
                DB::statement('CREATE TABLE acl_authority_control (id bigserial)');
                DB::statement('RESET ROLE');
                $this->assertFalse(DB::scalar("select pg_has_role('exam_omr_runtime', 'audit_authority', 'SET')"));
                $this->assertFalse(DB::scalar("select pg_has_role('exam_omr_runtime', 'exam_omr_migrator', 'SET')"));
                $this->assertFalse(DB::scalar('select has_table_privilege(?, ?, ?)', ['exam_omr_runtime', "$schema.acl_authority_control", 'INSERT']));
                DB::beginTransaction();
                try {
                    DB::statement('SET LOCAL SESSION AUTHORIZATION exam_omr_runtime');
                    DB::statement('GRANT exam_omr_migrator TO exam_omr_runtime WITH SET TRUE');
                    DB::statement('SET LOCAL ROLE exam_omr_migrator');
                    $this->assertSame('exam_omr_runtime', DB::scalar('select session_user'));
                    $this->assertSame(1, DB::affectingStatement('insert into acl_authority_control default values'));
                    $this->assertTrue(DB::scalar('select has_sequence_privilege(current_user, ?, ?)', ["$schema.acl_authority_control_id_seq", 'UPDATE']));
                } finally {
                    DB::rollBack();
                }
            }

            DB::statement('SET LOCAL ROLE exam_omr_migrator');
            try {
                DB::transaction(fn () => $migration->up());
                $this->assertFalse($mustAbort, 'The migration accepted a reachable administrative route.');
                $this->assertTrue(Schema::hasTable('institutional_account_audits'));
                DB::statement('ALTER TABLE institutional_account_audits ADD COLUMN ddl_probe text');
            } catch (QueryException $error) {
                $this->assertTrue($mustAbort, $error->getMessage());
                $this->assertStringContainsString('heredada o asumible', $error->getMessage());
                $this->assertFalse(Schema::hasTable('institutional_account_audits'));
                $this->assertNull(DB::scalar('select to_regclass(?)', ["$schema.institutional_account_audits_id_seq"]));
                $this->assertFalse(Schema::hasColumn('institutional_permission_grants', 'is_initial'));
                $this->assertFalse(Schema::hasColumn('users', 'access_status'));
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_initial_marker_is_reserved_for_teacher_link_management(): void
    {
        $institution = Institution::create(['code' => 'fixture', 'name' => 'Fixture']);
        [$first, $second] = User::factory()->count(2)->create()->all();
        $insert = fn (User $user, string $permission, bool $initial) => DB::table('institutional_permission_grants')->insert([
            'institution_id' => $institution->id, 'user_id' => $user->id, 'permission' => $permission,
            'approval_reference' => 'fixture', 'granted_at' => now(), 'is_initial' => $initial,
        ]);

        foreach ([['fixture.other', '23514'], ['teacher-links.manage', '23505']] as $index => [$permission, $state]) {
            if ($index === 1) {
                $insert($first, 'teacher-links.manage', true);
            }
            try {
                DB::transaction(fn () => $insert($second, $permission, true));
                $this->fail('The database accepted an invalid initial grant.');
            } catch (QueryException $error) {
                $this->assertSame(DB::getDriverName() === 'pgsql' ? $state : '23000', $error->errorInfo[0]);
            }
        }
        $insert($second, 'fixture.other', false);
        $insert($second, 'teacher-links.manage', false);
        $this->assertDatabaseCount('institutional_permission_grants', 3);
        $this->assertSame(1, DB::table('institutional_permission_grants')->where('is_initial', true)->count());
    }

    public function test_postgres_session_invalidation_failure_rolls_back_custodial_revocation(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires disposable PostgreSQL.');
        }
        $schema = DB::scalar('select current_schema()');
        PostgresAuditSchema::verify($schema);
        $institution = Institution::create(['code' => 'fixture', 'name' => 'Fixture']);
        $user = User::factory()->institutional()->create();
        DB::table('institutional_permission_grants')->insert([
            'institution_id' => $institution->id, 'user_id' => $user->id, 'permission' => 'teacher-links.manage',
            'approval_reference' => 'fixture', 'granted_at' => now(), 'is_initial' => true,
        ]);
        DB::table('sessions')->insert([
            ['id' => 'fixture-session-a', 'user_id' => $user->id, 'payload' => 'first', 'last_activity' => 1],
            ['id' => 'fixture-session-b', 'user_id' => $user->id, 'payload' => 'second', 'last_activity' => 2],
        ]);
        $sessions = DB::table('sessions')->orderBy('id')->get()->all();
        $grant = DB::table('institutional_permission_grants')->sole();
        $account = DB::table('users')->where('id', $user->id)->sole();
        DB::unprepared(<<<'SQL'
            CREATE SEQUENCE fixture_session_failure;
            CREATE FUNCTION fail_session_invalidation() RETURNS trigger LANGUAGE plpgsql AS $failure$
            BEGIN
                IF EXISTS (SELECT FROM users WHERE id = OLD.user_id AND access_status = 'revoked')
                   AND EXISTS (SELECT FROM institutional_permission_grants WHERE user_id = OLD.user_id AND revoked_at IS NOT NULL)
                THEN
                    PERFORM nextval('fixture_session_failure');
                END IF;
                RAISE EXCEPTION 'fixture session invalidation failure';
            END;
            $failure$;
            CREATE TRIGGER fail_session_invalidation BEFORE DELETE ON sessions
                FOR EACH ROW EXECUTE FUNCTION fail_session_invalidation();
            SQL);
        $process = new Process([PHP_BINARY, base_path('tests/Support/pgsql-account-bootstrap.php'), (string) $user->id,
            $schema, 'READ COMMITTED', 'revoke', 'fixture'], base_path(), ['APP_ENV' => 'testing'], timeout: 20);
        $this->assertSame(1, $process->run(), $process->getErrorOutput());
        $this->assertStringContainsString('No se completó la operación custodial', $process->getOutput());
        // Sequence advancement survives the worker's rollback and proves the trigger saw both prior updates.
        $this->assertTrue(DB::scalar('select is_called from fixture_session_failure'));
        $this->assertEquals($account, DB::table('users')->where('id', $user->id)->sole());
        $this->assertEquals($sessions, DB::table('sessions')->orderBy('id')->get()->all());
        $this->assertEquals($grant, DB::table('institutional_permission_grants')->sole());
        $this->assertDatabaseCount('institutional_account_audits', 0);
    }
}
