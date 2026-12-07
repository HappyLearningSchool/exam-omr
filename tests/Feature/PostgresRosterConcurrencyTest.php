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
            $user = User::factory()->create();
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
                        "select count(*) from pg_stat_activity where application_name = ? and wait_event_type = 'Lock' and query like '%teacher_links%for update%'",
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

    private function worker(User $user, string $key, string $schema, string $barrier, string $worker): Process
    {
        return new Process([
            PHP_BINARY, base_path('tests/Support/pgsql-roster-request.php'), (string) $user->id,
            $key, $barrier, $worker,
        ], base_path(), ['APP_ENV' => 'testing', 'OMR_PG_AUDIT_SCHEMA' => $schema], timeout: 20);
    }

    private function workerResult(Process $process): array
    {
        $this->assertSame(0, $process->wait(), $process->getErrorOutput());

        return json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
    }
}
