<?php

namespace Tests\Feature;

use App\Modules\InstitutionalAccess\LocalPasswordCustody;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\PostgresAuditSchema;
use Tests\TestCase;

final class PostgresPasswordCustodyTest extends TestCase
{
    public function test_password_custody_and_session_guard_on_disposable_postgres(): void
    {
        $url = getenv('OMR_PG_AUDIT_URL');
        if (! $url) {
            $this->markTestSkipped('Requires a disposable PostgreSQL audit database.');
        }
        PostgresAuditSchema::validateUrl($url);
        $this->assertNotSame(5432, parse_url($url, PHP_URL_PORT));
        $schema = PostgresAuditSchema::open($url, $this->beforeApplicationDestroyed(...));
        $db = DB::connection();
        $this->assertAuditIdentity($db, $schema);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->artisan('exam-omr:reset-local-password', ['user_id' => 1])->assertFailed();
        $this->mock(LocalPasswordCustody::class)->shouldReceive('allows')
            ->andReturnUsing(function (Connection $connection) use ($db, $schema): bool {
                $this->assertSame($db, $connection);
                $this->assertAuditIdentity($connection, $schema);

                return true;
            });

        $db->beginTransaction();
        try {
            $email = 'custody-fixture@example.test';
            $original = Hash::make('fixture-old-password');
            $id = $db->table('users')->insertGetId(['name' => 'Fixture', 'email' => $email, 'password' => $original]);
            $credentials = ['email' => $email, 'password' => 'fixture-old-password'];
            $runtime = $schema.'_runtime';
            $db->unprepared("CREATE ROLE \"$runtime\" NOLOGIN; GRANT USAGE ON SCHEMA \"$schema\" TO \"$runtime\"; GRANT SELECT ON users TO \"$runtime\"");
            $guard = Auth::guard('web');
            $db->statement("SET LOCAL ROLE \"$runtime\"");
            $this->assertTrue($guard->attempt($credentials));
            $guard->logout();
            $this->assertGuest();
            $this->assertNull($db->table('users')->where('id', $id)->value('remember_token'));
            $this->assertTokenWriteDenied($db, fn () => $guard->attempt($credentials, true));
            $db->statement('RESET ROLE');
            $db->table('users')->where('id', $id)->update(['remember_token' => 'legacy-fixture']);
            $db->statement("SET LOCAL ROLE \"$runtime\"");
            $this->assertTrue($guard->attempt($credentials));
            $this->assertTokenWriteDenied($db, $guard->logout(...));
            $this->assertTrue($guard->attempt($credentials, true));
            $this->assertTokenWriteDenied($db, $guard->logout(...));
            $db->statement('RESET ROLE');

            $db->table('sessions')->insert(['id' => 'previous', 'user_id' => $id, 'payload' => 'fixture', 'last_activity' => 1]);
            $db->table('password_reset_tokens')->insert(['email' => $email, 'token' => 'previous']);
            $runReset = fn () => $this->artisan('exam-omr:reset-local-password', ['user_id' => $id])
                ->expectsQuestion('Nueva contraseña', 'fixture-new-password')
                ->expectsQuestion('Confirma la nueva contraseña', 'fixture-new-password');
            $db->unprepared("CREATE FUNCTION deny_fixture_delete() RETURNS trigger LANGUAGE plpgsql AS 'BEGIN RAISE EXCEPTION ''fixture rollback''; END'; CREATE TRIGGER deny_fixture_delete BEFORE DELETE ON password_reset_tokens FOR EACH ROW EXECUTE FUNCTION deny_fixture_delete()");
            $runReset()->assertFailed();
            $this->assertSame($original, $db->table('users')->where('id', $id)->value('password'));
            $this->assertSame('legacy-fixture', $db->table('users')->where('id', $id)->value('remember_token'));
            $this->assertSame(1, $db->table('sessions')->count());
            $this->assertSame(1, $db->table('password_reset_tokens')->count());

            $db->statement('DROP TRIGGER deny_fixture_delete ON password_reset_tokens');
            $runReset()->assertSuccessful();
            $this->assertTrue(Hash::check('fixture-new-password', $db->table('users')->where('id', $id)->value('password')));
            $this->assertNull($db->table('users')->where('id', $id)->value('remember_token'));
            $this->assertSame(0, $db->table('sessions')->count());
            $this->assertSame(0, $db->table('password_reset_tokens')->count());
        } finally {
            $db->rollBack(0);
        }
    }

    private function assertAuditIdentity(Connection $db, string $schema): void
    {
        PostgresAuditSchema::verify($schema);
        $this->assertSame('exam_omr_audit', $db->scalar('select current_user'));
    }

    private function assertTokenWriteDenied(Connection $db, callable $operation): void
    {
        try {
            $db->transaction($operation);
            $this->fail('Expected PostgreSQL to deny a remember token update.');
        } catch (QueryException $exception) {
            $this->assertSame('42501', $exception->errorInfo[0]);
            $this->assertStringContainsString('"remember_token"', $exception->getSql());
        }
    }
}
