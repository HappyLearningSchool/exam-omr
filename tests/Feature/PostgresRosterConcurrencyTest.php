<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AcademicIntegration\RosterSnapshot;
use App\Modules\InstitutionalAccess\Institution;
use App\Modules\InstitutionalAccess\TeacherLink;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\PostgresAuditSchema;
use Tests\TestCase;

final class PostgresRosterConcurrencyTest extends TestCase
{
    public function test_simultaneous_requests_preserve_idempotency_and_history_in_postgres(): void
    {
        $url = getenv('OMR_PG_AUDIT_URL');
        if (! $url) {
            $this->markTestSkipped('Requires OMR_PG_AUDIT_URL for a disposable PostgreSQL database.');
        }
        $schema = PostgresAuditSchema::open($url, $this->beforeApplicationDestroyed(...));
        $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.$schema;
        try {
            $institution = Institution::create(['code' => 'audit', 'name' => 'Fixture']);
            $user = User::factory()->institutional()->create();
            $link = TeacherLink::create([
                'institution_id' => $institution->id, 'user_id' => $user->id,
                'external_teacher_id' => '7', 'verified_at' => now(),
            ]);

            $same = $this->runPair($user, ['same', 'same'], $schema, $barrier);
            $statuses = array_column($same, 'status');
            sort($statuses);
            $this->assertSame([200, 201], $statuses);
            $this->assertSame($same[0]['payload']['data']['id'], $same[1]['payload']['data']['id']);
            $this->assertDatabaseCount('roster_snapshots', 1);
            $this->assertDatabaseCount('roster_snapshot_entries', 1);

            $different = $this->runPair($user, ['refresh-a', 'refresh-b'], $schema, $barrier);
            $this->assertSame([201, 201], array_column($different, 'status'));
            $this->assertNotSame($different[0]['payload']['data']['id'], $different[1]['payload']['data']['id']);
            $this->assertDatabaseCount('roster_snapshots', 3);
            $this->assertDatabaseCount('roster_snapshot_entries', 3);
            foreach (RosterSnapshot::with('entries')->get() as $snapshot) {
                $this->assertEquals($link->id, $snapshot->teacher_link_id);
                $this->assertSame('21', $snapshot->course_offering_id);
                $this->assertSame('2026-12-07T12:00:00.123456Z', $snapshot->roster_generated_at->toISOString());
                $this->assertCount(1, $snapshot->entries);
                $this->assertSame('31', $snapshot->entries->sole()->student_id);
                $this->assertSame('00042', $snapshot->entries->sole()->enrollment_no);
            }
            $this->assertPostgresConstraints(RosterSnapshot::with('entries')->firstOrFail());
            $this->assertRestrictedRuntimeRaces($user, $schema, $barrier);
            $this->assertRevocationWins($user, $link, $schema, $barrier);
        } finally {
            File::deleteDirectory($barrier);
        }
    }

    private function assertPostgresConstraints(RosterSnapshot $snapshot): void
    {
        $entry = $snapshot->entries->sole();
        $this->assertSqlState('23505', fn () => $snapshot->replicate()->save());
        $this->assertSqlState('23505', fn () => $entry->replicate()->fill(['enrollment_id' => '42'])->save());
        $this->assertSqlState('23505', fn () => $entry->replicate()->fill(['student_id' => '32'])->save());
        $this->assertSqlState('23503', fn () => $snapshot->replicate()->fill(['teacher_link_id' => 0])->save());
        $this->assertDatabaseCount('roster_snapshots', 3);
        $this->assertDatabaseCount('roster_snapshot_entries', 3);
    }

    private function assertSqlState(string $expected, callable $operation): void
    {
        try {
            DB::transaction($operation);
            $this->fail('Expected a PostgreSQL integrity violation.');
        } catch (QueryException $exception) {
            $this->assertSame($expected, $exception->errorInfo[0]);
        }
    }

    private function assertRestrictedRuntimeRaces(User $user, string $schema, string $barrier): void
    {
        $role = $schema.'_runtime';
        DB::unprepared("
            CREATE ROLE \"$role\" NOLOGIN;
            GRANT USAGE ON SCHEMA \"$schema\" TO \"$role\";
            GRANT SELECT ON users, institutions, teacher_links, roster_snapshots, roster_snapshot_entries TO \"$role\";
            GRANT INSERT ON roster_snapshots, roster_snapshot_entries TO \"$role\";
            GRANT USAGE ON SEQUENCE roster_snapshots_id_seq, roster_snapshot_entries_id_seq TO \"$role\";
            GRANT EXECUTE ON FUNCTION lock_active_teacher_link(bigint, bigint) TO \"$role\";
        ");
        try {
            $this->assertFalse(DB::scalar('select has_any_column_privilege(?, ?, ?)', [$role, "$schema.users", 'UPDATE']));
            $this->assertAccountTransitionWins($user, $schema, $barrier, false);
            $this->assertAccountTransitionWins($user, $schema, $barrier, true);
            $this->assertAccountTransitionWins($user, $schema, $barrier, true, failAudit: true);
        } finally {
            DB::unprepared("DROP OWNED BY \"$role\"; DROP ROLE \"$role\"");
        }
    }

    private function assertAccountTransitionWins(User $user, string $schema, string $barrier, bool $readOnly, bool $failAudit = false): void
    {
        File::delete([$barrier.DIRECTORY_SEPARATOR.'a', $barrier.DIRECTORY_SEPARATOR.'b']);
        $worker = $this->worker($user, $readOnly ? 'during-suspension-read' : 'during-account-revocation', $schema, $barrier, 'a', restricted: true);
        $custodian = new Process([PHP_BINARY, base_path('tests/Support/pgsql-account-bootstrap.php'), (string) $user->id, $schema,
            'REPEATABLE READ', $readOnly ? 'suspend' : 'revoke', 'audit'], base_path(), ['APP_ENV' => 'testing'], timeout: 20);
        $gate = random_int(1, PHP_INT_MAX);
        $audits = DB::table('institutional_account_audits')->count();
        DB::unprepared("
            CREATE FUNCTION fixture_audit_gate() RETURNS trigger LANGUAGE plpgsql AS \$gate\$
            BEGIN
                PERFORM pg_advisory_xact_lock($gate);
                ".($failAudit ? "RAISE EXCEPTION 'fixture audit failure';" : '').'
                RETURN NEW;
            END;
            $gate$;
            CREATE TRIGGER fixture_audit_gate BEFORE INSERT ON institutional_account_audits
            FOR EACH ROW EXECUTE FUNCTION fixture_audit_gate();
        ');
        DB::selectOne('select pg_advisory_lock(?)', [$gate]);
        try {
            $worker->start();
            $marker = $barrier.DIRECTORY_SEPARATOR.'a';
            $deadline = microtime(true) + 10;
            while (! is_file($marker) && $worker->isRunning() && microtime(true) < $deadline) {
                usleep(20_000);
                clearstatcache(true, $marker);
            }
            $this->assertFileExists($marker);
            $custodian->start();
            $this->assertAdvisoryWait($schema, '%insert%institutional_account_audits%', $custodian);
            if (! $readOnly) {
                touch($barrier.DIRECTORY_SEPARATOR.'b');
                $this->assertAdvisoryWait($schema, '%pg_advisory_xact_lock%', $worker);
            }
            $this->assertTrue(DB::scalar('select pg_advisory_unlock(?)', [$gate]));
            $this->assertSame($failAudit ? 1 : 0, $custodian->wait(), $custodian->getOutput());
            touch($barrier.DIRECTORY_SEPARATOR.'b');
            $result = $this->workerResult($worker);
            if ($failAudit) {
                $this->assertSame(200, $result['status']);
            } else {
                $this->assertSame(['status' => 403, 'payload' => ['error' => 'institutional_access_required']], $result);
            }
            $this->assertSame($failAudit ? 'active' : ($readOnly ? 'suspended' : 'revoked'), $user->fresh()->access_status);
            $this->assertDatabaseCount('institutional_account_audits', $audits + ($failAudit ? 0 : 1));
            $this->assertDatabaseCount('roster_snapshots', 3);
            $this->assertDatabaseCount('roster_snapshot_entries', 3);
        } finally {
            $custodian->stop();
            $worker->stop();
            DB::selectOne('select pg_advisory_unlock(?)', [$gate]);
            DB::unprepared('DROP TRIGGER fixture_audit_gate ON institutional_account_audits; DROP FUNCTION fixture_audit_gate();');
            DB::table('users')->where('id', $user->id)->update(['access_status' => 'active']);
        }
    }

    private function assertAdvisoryWait(string $schema, string $queryPattern, Process $process): void
    {
        $deadline = microtime(true) + 8;
        do {
            $waiting = (int) DB::scalar(
                "select count(*) from pg_stat_activity where application_name = ? and wait_event = 'advisory' and query like ?",
                [$schema, $queryPattern],
            );
            if ($waiting === 1) {
                break;
            }
            usleep(20_000);
        } while ($process->isRunning() && microtime(true) < $deadline);
        $this->assertSame(1, $waiting, $process->getErrorOutput());
    }

    private function assertRevocationWins(User $user, TeacherLink $link, string $schema, string $barrier): void
    {
        File::delete([$barrier.DIRECTORY_SEPARATOR.'a', $barrier.DIRECTORY_SEPARATOR.'b']);
        touch($barrier.DIRECTORY_SEPARATOR.'b');
        $worker = $this->worker($user, 'during-revocation', $schema, $barrier, 'a');
        try {
            DB::transaction(function () use ($link, $schema, $worker): void {
                TeacherLink::whereKey($link->id)->lockForUpdate()->firstOrFail();
                $worker->start();
                $deadline = microtime(true) + 10;
                do {
                    // Read a fresh activity snapshot inside the revocation transaction.
                    DB::statement('select pg_stat_clear_snapshot()');
                    $blocked = (int) DB::scalar(
                        "select count(*) from pg_stat_activity where application_name = ? and wait_event_type = 'Lock' and query like '%lock_active_teacher_link%'",
                        [$schema],
                    );
                    if ($blocked > 0) {
                        break;
                    }
                    usleep(20_000);
                } while ($worker->isRunning() && microtime(true) < $deadline);
                $this->assertSame(1, $blocked, 'The snapshot request must be waiting for the teacher link row.');
                $link->update(['revoked_at' => now()]);
            });
            $result = $this->workerResult($worker);
            $this->assertSame(403, $result['status']);
            $this->assertSame(['error' => 'teacher_link_required'], $result['payload']);
            $this->assertDatabaseCount('roster_snapshots', 3);
            $this->assertDatabaseCount('roster_snapshot_entries', 3);
        } finally {
            $worker->stop();
        }
    }

    private function runPair(User $user, array $keys, string $schema, string $barrier): array
    {
        File::ensureDirectoryExists($barrier);
        File::delete([$barrier.DIRECTORY_SEPARATOR.'a', $barrier.DIRECTORY_SEPARATOR.'b']);
        $processes = [];
        try {
            foreach (['a', 'b'] as $index => $worker) {
                $process = $this->worker($user, $keys[$index], $schema, $barrier, $worker);
                $process->start();
                $processes[] = $process;
            }

            return array_map($this->workerResult(...), $processes);
        } finally {
            foreach ($processes as $process) {
                $process->stop();
            }
        }
    }

    private function worker(User $user, string $key, string $schema, string $barrier, string $worker, bool $restricted = false): Process
    {
        return new Process([
            PHP_BINARY, base_path('tests/Support/pgsql-roster-request.php'), (string) $user->id,
            $key, $barrier, $worker,
        ], base_path(), ['APP_ENV' => 'testing', 'OMR_PG_AUDIT_SCHEMA' => $schema, 'OMR_PG_AUDIT_RUNTIME' => $restricted ? '1' : '0'], timeout: 20);
    }

    private function workerResult(Process $process): array
    {
        $this->assertSame(0, $process->wait(), $process->getErrorOutput());

        return json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
    }
}
