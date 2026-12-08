<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AcademicIntegration\RosterSnapshotEntry;
use App\Modules\InstitutionalAccess\Institution;
use App\Modules\InstitutionalAccess\TeacherAdminConnection;
use App\Modules\InstitutionalAccess\TeacherLink;
use App\Modules\InstitutionalAccess\TeacherLinkAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PostgresAuditSchema;
use Tests\TestCase;

final class AcademicIntegrationTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as private refreshSqliteDatabase;
    }

    public function refreshDatabase(): void
    {
        $url = getenv('OMR_PG_AUDIT_URL');
        if (! $url) {
            $this->refreshSqliteDatabase();

            return;
        }

        PostgresAuditSchema::open($url, $this->beforeApplicationDestroyed(...));
    }

    private const BASE = 'https://cuaderno.example.test/api/integrations/omr';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('t', 32)),
            'cuaderno.url' => 'https://cuaderno.example.test/api',
            'cuaderno.token' => '7|fixture-token',
            'cuaderno.institution_code' => 'test',
        ]);
        Http::preventStrayRequests();
    }

    public function test_login_and_paginated_assignments_use_only_the_linked_teacher(): void
    {
        $user = $this->teacher();
        $this->getJson('/academic/assignments')->assertUnauthorized();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertUnprocessable();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])->assertNoContent();

        Http::fake([
            self::BASE.'/teacher-assignments*' => Http::sequence()
                ->push($this->page([$this->assignment()], true, 1))
                ->push($this->page([$this->assignment('201', '22', 'inactive')], false, 2)),
        ]);
        $this->getJson('/academic/assignments?teacher_id=999')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.course_offering_id', '21')
            ->assertJsonPath('data.0.course_offering.section.id', '14');
        foreach ([1, 2] as $page) {
            Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
                && $request->url() === self::BASE.'/teacher-assignments?teacher_id=7&page='.$page
                && $request->hasHeader('Authorization', 'Bearer 7|fixture-token')
                && $request->hasHeader('Accept', 'application/json'));
        }
    }

    public function test_current_and_legacy_password_hashes_authenticate_without_writes_and_logout_invalidates_access(): void
    {
        foreach ([4, 5] as $cost) {
            $hash = password_hash('fixture-password', PASSWORD_BCRYPT, ['cost' => $cost]);
            $user = User::factory()->institutional()->create();
            DB::table('users')->where('id', $user->id)->update(['password' => $hash]);

            $this->postJson('/login', ['email' => $user->email, 'password' => 'fixture-password'])->assertNoContent();
            $this->assertAuthenticatedAs($user);
            $this->assertSame($hash, $user->fresh()->password);
            $this->postJson('/logout')->assertNoContent();
            $this->assertGuest();
            $this->getJson('/academic/assignments')->assertUnauthorized();
        }
    }

    public function test_local_account_provisioning_requires_institutional_activation(): void
    {
        $email = 'provisioned@happylearningschool.net';
        $password = 'synthetic-password';

        $this->artisan('exam-omr:create-user', ['email' => $email, 'name' => 'Fixture'])
            ->expectsQuestion('Contraseña', $password)
            ->expectsQuestion('Repite la contraseña', $password)
            ->assertSuccessful();

        $this->postJson('/login', ['email' => $email, 'password' => $password])->assertUnprocessable();
        $this->getJson('/academic/assignments')->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_missing_revoked_or_foreign_link_cannot_contact_cuaderno(): void
    {
        Http::fake([]);
        $this->actingAs(User::factory()->institutional()->create())->getJson('/academic/assignments')
            ->assertForbidden()->assertJsonPath('error', 'teacher_link_required');
        $user = $this->teacher();
        config()->set('cuaderno.institution_code', 'another');
        $this->actingAs($user)->getJson('/academic/assignments')->assertForbidden();
        config()->set('cuaderno.institution_code', 'test');
        TeacherLink::where('user_id', $user->id)->update(['revoked_at' => now()]);
        $this->getJson('/academic/assignments')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_operator_cannot_reassign_a_verified_or_revoked_teacher_identity(): void
    {
        $this->mock(TeacherAdminConnection::class)->shouldReceive('open')->andReturn(DB::connection());
        $institution = Institution::create(['code' => 'test', 'name' => 'Fixture']);
        $operator = User::factory()->institutional()->create();
        DB::table('institutional_permission_grants')->insert([
            'institution_id' => $institution->id, 'user_id' => $operator->id, 'permission' => 'teacher-links.manage',
            'approval_reference' => 'APPROVAL-FIXTURE', 'granted_at' => now(),
        ]);
        $first = User::factory()->institutional()->create();
        $second = User::factory()->institutional()->create();
        $command = fn (User $account, bool $revoke = false) => $this->artisan('cuaderno:link-teacher', [
            'operator_id' => $operator->id, 'user_id' => $account->id, 'teacher_id' => '7', '--revoke' => $revoke,
        ])->expectsQuestion('Contraseña del operador', 'password')
            ->expectsQuestion('Referencia del registro oficial de CuadernoNota', 'REG-7')
            ->expectsQuestion('Referencia de la confirmación del colegio', 'CONF-7')
            ->expectsQuestion('Motivo', 'Verificación institucional');

        $command($first)->assertSuccessful();
        $command($second)->assertFailed();
        $command($first, true)->assertSuccessful();
        $command($second)->assertFailed();
        $command($first)->assertFailed();
        $this->assertDatabaseCount('teacher_links', 1);
        $this->assertDatabaseCount('teacher_link_audits', 2);
        foreach (['created', 'revoked'] as $operation) {
            $this->assertDatabaseHas('teacher_link_audits', [
                'operator_id' => $operator->id, 'user_id' => $first->id, 'institution_id' => $institution->id,
                'external_teacher_id' => '7', 'operation' => $operation, 'official_record_reference' => 'REG-7',
                'school_confirmation_reference' => 'CONF-7', 'reason' => 'Verificación institucional',
            ]);
        }
        $this->actingAs($first)->getJson('/academic/assignments')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_teacher_link_administration_rejects_unauthorized_wrong_scope_and_self_service(): void
    {
        $institution = Institution::create(['code' => 'test', 'name' => 'Fixture']);
        $foreign = Institution::create(['code' => 'foreign', 'name' => 'Fixture']);
        $target = User::factory()->institutional()->create();
        $operator = User::factory()->institutional()->create();
        $service = app(TeacherLinkAdministration::class);
        $evidence = ['official_record_reference' => 'REG', 'school_confirmation_reference' => 'CONF', 'reason' => 'Motivo'];
        $existing = TeacherLink::create([
            'institution_id' => $institution->id, 'user_id' => $target->id,
            'external_teacher_id' => '7', 'verified_at' => now(),
        ]);
        foreach ([false, true] as $revoke) {
            try {
                $service->change(DB::connection(), $operator, (string) $target->id, '7', $evidence, $revoke);
                $this->fail('An ordinary user cannot administer links.');
            } catch (AuthorizationException) {
                $this->assertDatabaseCount('teacher_link_audits', 0);
                $this->assertNull($existing->refresh()->revoked_at);
            }
        }
        foreach ([[$operator, $foreign, $target], [$target, $institution, $target]] as [$actor, $scope, $account]) {
            DB::table('institutional_permission_grants')->insert([
                'institution_id' => $scope->id, 'user_id' => $actor->id, 'permission' => 'teacher-links.manage',
                'approval_reference' => 'APPROVAL', 'granted_at' => now(),
            ]);
            try {
                $service->change(DB::connection(), $actor, (string) $account->id, '7', $evidence, false);
                $this->fail('Wrong scope or self-link must be denied.');
            } catch (AuthorizationException) {
                $this->assertDatabaseCount('teacher_links', 1);
            }
        }
    }

    public function test_missing_evidence_and_audit_failure_prevent_link_persistence(): void
    {
        $institution = Institution::create(['code' => 'test', 'name' => 'Fixture']);
        $target = User::factory()->institutional()->create();
        $operator = User::factory()->institutional()->create();
        $db = DB::connection();
        $db->table('institutional_permission_grants')->insert([
            'institution_id' => $institution->id, 'user_id' => $operator->id, 'permission' => 'teacher-links.manage',
            'approval_reference' => 'APPROVAL', 'granted_at' => now(),
        ]);
        $service = app(TeacherLinkAdministration::class);
        $this->assertFalse($service->change($db, $operator, (string) $target->id, '7', [], false));
        $db->listen(static function (QueryExecuted $query): void {
            if (str_starts_with($query->sql, 'insert into "teacher_link_audits"')) {
                throw new \RuntimeException('Audit write failed');
            }
        });
        try {
            $service->change($db, $operator, (string) $target->id, '7',
                ['official_record_reference' => 'REG', 'school_confirmation_reference' => 'CONF', 'reason' => 'Motivo'], false);
            $this->fail('Expected the audit failure.');
        } catch (\RuntimeException $failure) {
            $this->assertSame('Audit write failed', $failure->getMessage());
        }
        $this->assertDatabaseCount('teacher_links', 0);
        $this->assertDatabaseCount('teacher_link_audits', 0);
    }

    public function test_inactive_and_foreign_offerings_are_rejected_without_roster_requests(): void
    {
        $this->actingAs($this->teacher());
        Http::fake([self::BASE.'/teacher-assignments*' => Http::response($this->page([
            $this->assignment('11', '21', 'inactive'),
        ]))]);

        $this->getJson('/academic/offers/21/roster')->assertForbidden();
        $this->getJson('/academic/offers/99/roster')->assertForbidden();
        Http::assertSentCount(2);
    }

    public function test_intermediate_failure_or_repeated_page_invalidates_the_whole_query(): void
    {
        $this->actingAs($this->teacher());
        Http::fake([self::BASE.'/teacher-assignments*' => Http::sequence()
            ->push($this->page([$this->assignment()], true))->push([], 409)
            ->push($this->page([$this->assignment()], true))->push($this->page([$this->assignment()], false, 2))]);

        $this->getJson('/academic/offers/21/roster')->assertConflict();
        $this->getJson('/academic/assignments')->assertStatus(502)->assertJsonPath('error', 'cuaderno_invalid_response');
    }

    public function test_successful_snapshot_preserves_identity_and_is_idempotent(): void
    {
        $this->actingAs($this->teacher());
        $this->fakeRoster($this->roster([$this->student()]));
        $this->getJson('/academic/offers/21/roster')->assertOk()
            ->assertJsonPath('data.students.0.enrollment_no', '00042')
            ->assertJsonPath('data.students.0.enrolled_at', '2027-01-10')
            ->assertJsonPath('data.students.0.student_active', false);

        $path = '/academic/offers/21/roster-snapshots';
        $headers = ['Idempotency-Key' => 'first'];
        $id = $this->postJson($path, [], $headers)->assertCreated()
            ->assertJsonPath('data.roster_generated_at', '2026-12-07T12:00:00.123456Z')->json('data.id');
        $this->postJson($path, [], $headers)->assertOk()->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.roster_generated_at', '2026-12-07T12:00:00.123456Z');
        $this->assertDatabaseCount('roster_snapshots', 1);
        $this->assertDatabaseHas('roster_snapshot_entries', [
            'student_id' => '31', 'enrollment_id' => '41', 'enrollment_no' => '00042', 'enrollment_status' => 'active',
        ]);
        Http::assertSentCount(5);
    }

    public function test_reusing_an_operation_key_for_a_different_offering_fails(): void
    {
        $this->actingAs($this->teacher());
        Http::fake([
            self::BASE.'/teacher-assignments*' => Http::response($this->page([
                $this->assignment(), $this->assignment('12', '22'),
            ])),
            self::BASE.'/courses/21/roster' => Http::response($this->roster([$this->student()])),
        ]);
        $headers = ['Idempotency-Key' => 'same'];
        $this->postJson('/academic/offers/21/roster-snapshots', [], $headers)->assertCreated();
        $this->postJson('/academic/offers/22/roster-snapshots', [], $headers)
            ->assertConflict()->assertJsonPath('error', 'operation_key_conflict');
        $this->assertDatabaseCount('roster_snapshots', 1);
    }

    public function test_new_key_creates_a_separate_snapshot_without_overwriting_history(): void
    {
        $this->actingAs($this->teacher());
        Http::fake([
            self::BASE.'/teacher-assignments*' => Http::response($this->page([$this->assignment()])),
            self::BASE.'/courses/21/roster' => Http::sequence()
                ->push($this->roster([$this->student()]))
                ->push($this->roster([$this->student(32, 42)])),
        ]);
        $path = '/academic/offers/21/roster-snapshots';
        $first = $this->postJson($path, [], ['Idempotency-Key' => 'initial'])->assertCreated()->json('data.id');
        $second = $this->postJson($path, [], ['Idempotency-Key' => 'refresh'])->assertCreated()->json('data.id');
        $this->assertNotSame($first, $second);
        $this->assertDatabaseHas('roster_snapshot_entries', ['roster_snapshot_id' => $first, 'student_id' => '31']);
        $this->assertDatabaseHas('roster_snapshot_entries', ['roster_snapshot_id' => $second, 'student_id' => '32']);
        $this->assertDatabaseCount('roster_snapshot_entries', 2);
    }

    public function test_same_external_identifiers_and_key_do_not_cross_institutions(): void
    {
        $first = $this->teacher();
        $second = User::factory()->institutional()->create();
        $other = Institution::create(['code' => 'other', 'name' => 'Other fixture']);
        $secondLink = TeacherLink::create([
            'user_id' => $second->id, 'institution_id' => $other->id,
            'external_teacher_id' => '7', 'verified_at' => now(),
        ]);
        $this->fakeRoster($this->roster([$this->student()]));
        $path = '/academic/offers/21/roster-snapshots';
        $headers = ['Idempotency-Key' => 'shared'];
        $id = $this->actingAs($first)->postJson($path, [], $headers)->assertCreated()->json('data.id');
        $this->actingAs($second)->postJson($path, [], $headers)->assertForbidden();
        Http::assertSentCount(2);

        config()->set('cuaderno.institution_code', 'other');
        $otherId = $this->postJson($path, [], $headers)->assertCreated()->json('data.id');
        $this->assertNotSame($id, $otherId);
        $this->assertDatabaseHas('roster_snapshots', ['id' => $otherId, 'teacher_link_id' => $secondLink->id]);
        $this->assertDatabaseHas('roster_snapshots', [
            'id' => $id, 'teacher_link_id' => TeacherLink::where('user_id', $first->id)->value('id'),
        ]);
    }

    public function test_revocation_blocks_replay_and_preserves_existing_history(): void
    {
        $user = $this->teacher();
        $this->actingAs($user);
        $this->fakeRoster($this->roster([$this->student()]));
        $path = '/academic/offers/21/roster-snapshots';
        $headers = ['Idempotency-Key' => 'history'];
        $id = $this->postJson($path, [], $headers)->assertCreated()->json('data.id');

        TeacherLink::where('user_id', $user->id)->update(['revoked_at' => now()]);
        $this->postJson($path, [], $headers)->assertForbidden();
        Http::assertSentCount(2);
        $this->assertDatabaseHas('roster_snapshot_entries', ['roster_snapshot_id' => $id, 'student_id' => '31']);
    }

    public function test_revocation_while_waiting_for_upstream_discards_assignments(): void
    {
        $user = $this->teacher();
        $this->actingAs($user);
        Http::fake([self::BASE.'/teacher-assignments*' => function () use ($user) {
            TeacherLink::where('user_id', $user->id)->update(['revoked_at' => now()]);

            return Http::response($this->page([$this->assignment()]));
        }]);

        $this->getJson('/academic/assignments')->assertForbidden()
            ->assertExactJson(['error' => 'teacher_link_required']);
    }

    public function test_revocation_during_roster_fetch_prevents_snapshot_persistence(): void
    {
        $user = $this->teacher();
        $this->actingAs($user);
        Http::fake([
            self::BASE.'/teacher-assignments*' => Http::response($this->page([$this->assignment()])),
            self::BASE.'/courses/21/roster' => function () use ($user) {
                TeacherLink::where('user_id', $user->id)->update(['revoked_at' => now()]);

                return Http::response($this->roster([$this->student()]));
            },
        ]);

        $this->postJson('/academic/offers/21/roster-snapshots', [], ['Idempotency-Key' => 'revoked'])
            ->assertForbidden()->assertExactJson(['error' => 'teacher_link_required']);
        $this->assertDatabaseCount('roster_snapshots', 0);
        $this->assertDatabaseCount('roster_snapshot_entries', 0);
    }

    public function test_real_database_constraint_rolls_back_and_does_not_log_student_data(): void
    {
        $this->actingAs($this->teacher());
        $this->fakeRoster($this->roster([$this->student(), $this->student(32, 42)]));
        Log::spy();
        RosterSnapshotEntry::creating(static function (RosterSnapshotEntry $entry): void {
            $entry->student_id = '31';
        });
        try {
            $this->postJson('/academic/offers/21/roster-snapshots', [], ['Idempotency-Key' => 'constraint'])
                ->assertServiceUnavailable()->assertExactJson(['error' => 'academic_storage_failure'])
                ->assertHeader('Cache-Control', 'no-store, private');
            Log::shouldHaveReceived('error')->once()->with('academic_storage_failure');
            $this->assertDatabaseCount('roster_snapshots', 0);
            $this->assertDatabaseCount('roster_snapshot_entries', 0);
        } finally {
            RosterSnapshotEntry::flushEventListeners();
        }
    }

    public function test_duplicate_identity_prevents_persisting_any_roster_entries(): void
    {
        $this->actingAs($this->teacher());
        $this->fakeRoster($this->roster([$this->student(), $this->student(31, 42)]));
        $this->postJson('/academic/offers/21/roster-snapshots', [], ['Idempotency-Key' => 'duplicates'])
            ->assertConflict();
        $this->assertDatabaseCount('roster_snapshots', 0);
        $this->assertDatabaseCount('roster_snapshot_entries', 0);
    }

    public function test_explicit_empty_roster_is_distinct_from_a_partial_roster(): void
    {
        $this->actingAs($this->teacher());
        $partial = $this->roster([]);
        $partial['data']['meta']['total'] = 1;
        Http::fake([
            self::BASE.'/teacher-assignments*' => Http::response($this->page([$this->assignment()])),
            self::BASE.'/courses/21/roster' => Http::sequence()->push($this->roster([]))->push($partial),
        ]);
        $this->postJson('/academic/offers/21/roster-snapshots', [], ['Idempotency-Key' => 'empty'])
            ->assertCreated()->assertJsonPath('data.count', 0);
        $this->postJson('/academic/offers/21/roster-snapshots', [], ['Idempotency-Key' => 'broken'])->assertStatus(502);
        $this->assertDatabaseCount('roster_snapshots', 1);
    }

    public function test_changed_section_between_assignment_and_roster_is_a_conflict(): void
    {
        $this->actingAs($this->teacher());
        $roster = $this->roster([$this->student()]);
        $roster['data']['course_offering']['section']['id'] = 99;
        $this->fakeRoster($roster);
        $this->postJson('/academic/offers/21/roster-snapshots', [], ['Idempotency-Key' => 'changed'])
            ->assertConflict()->assertJsonPath('error', 'cuaderno_offering_changed');
        $this->assertDatabaseCount('roster_snapshots', 0);
    }

    #[DataProvider('statuses')]
    public function test_roster_errors_are_distinct_and_do_not_persist(int $upstream, int $local, string $reason): void
    {
        $this->actingAs($this->teacher());
        $this->fakeRoster(['message' => 'Remote payload'], $upstream);
        $this->postJson('/academic/offers/21/roster-snapshots', [], ['Idempotency-Key' => 'failed'])
            ->assertStatus($local)->assertExactJson(['error' => $reason]);
        $this->assertDatabaseCount('roster_snapshots', 0);
        Http::assertSentCount(2);
    }

    public static function statuses(): array
    {
        return [
            [401, 502, 'cuaderno_credentials_rejected'],
            [403, 502, 'cuaderno_access_denied'],
            [404, 404, 'cuaderno_resource_missing'],
            [409, 409, 'cuaderno_integrity_conflict'],
        ];
    }

    public function test_connectivity_retries_are_bounded_and_a_later_attempt_can_succeed(): void
    {
        $this->actingAs($this->teacher());
        Http::fake([self::BASE.'/teacher-assignments*' => Http::response($this->page([$this->assignment()])),
            self::BASE.'/courses/21/roster' => Http::sequence()->pushFailedConnection('simulated timeout')
                ->push([], 503)->push($this->roster([$this->student()]))
                ->pushFailedConnection()->pushFailedConnection()->pushFailedConnection(),
        ]);
        $path = '/academic/offers/21/roster-snapshots';
        $this->postJson($path, [], ['Idempotency-Key' => 'good'])->assertCreated();
        $this->postJson($path, [], ['Idempotency-Key' => 'timeout'])->assertServiceUnavailable()
            ->assertJsonPath('error', 'cuaderno_unreachable');
        $this->assertDatabaseCount('roster_snapshots', 1);
    }

    public function test_entry_persistence_failure_rolls_back_entire_snapshot(): void
    {
        $this->actingAs($this->teacher());
        $this->fakeRoster($this->roster([$this->student(), $this->student(32, 42)]));
        RosterSnapshotEntry::creating(static function (RosterSnapshotEntry $entry): void {
            if ($entry->student_id === '32') {
                throw new \RuntimeException('Simulated storage failure');
            }
        });
        try {
            $this->postJson('/academic/offers/21/roster-snapshots', [], ['Idempotency-Key' => 'rollback'])
                ->assertServerError();
            $this->assertDatabaseCount('roster_snapshots', 0);
            $this->assertDatabaseCount('roster_snapshot_entries', 0);
        } finally {
            RosterSnapshotEntry::flushEventListeners();
        }
    }

    private function teacher(): User
    {
        $user = User::factory()->institutional()->create();
        $institution = Institution::create(['code' => 'test', 'name' => 'Fixture']);
        TeacherLink::create([
            'user_id' => $user->id, 'institution_id' => $institution->id,
            'external_teacher_id' => '7', 'verified_at' => now(),
        ]);

        return $user;
    }

    private function assignment(string $id = '11', string $offering = '21', string $status = 'active'): array
    {
        return [
            'teacher_assignment_id' => (int) $id, 'teacher_id' => 7, 'course_offering_id' => (int) $offering,
            'status' => $status, 'course_offering' => $this->offering((int) $offering),
        ];
    }

    private function page(array $rows, bool $more = false, int $page = 1): array
    {
        if ($more) {
            for ($index = count($rows); $index < 100; $index++) {
                $id = (string) (100 + $index);
                $rows[] = $this->assignment($id, $id, 'inactive');
            }
        }

        return ['data' => $rows, 'meta' => ['page' => $page, 'per_page' => 100, 'has_more' => $more]];
    }

    private function student(int $student = 31, int $enrollment = 41): array
    {
        return ['student_id' => $student, 'enrollment_id' => $enrollment, 'enrollment_no' => '00042',
            'name' => 'Fixture', 'last_name' => 'Student', 'student_active' => false, 'enrollment_status' => 'active',
            'enrolled_at' => '2027-01-10', 'ended_at' => null, 'end_reason' => null];
    }

    private function roster(array $students): array
    {
        return ['data' => [
            'course_offering' => $this->offering(21), 'roster_generated_at' => '2026-12-07T12:00:00.123456Z',
            'students' => $students, 'meta' => ['total' => count($students)],
        ]];
    }

    private function offering(int $id): array
    {
        return [
            'id' => $id, 'status' => 'active',
            'subject' => ['id' => 1, 'name' => 'Asignatura 1'],
            'section' => ['id' => 14, 'name' => 'A'],
            'grade' => ['id' => 6, 'name' => '6.º'],
            'academic_year' => ['id' => 26, 'name' => '2026-2027'],
        ];
    }

    private function fakeRoster(array $body, int $status = 200): void
    {
        Http::fake([
            self::BASE.'/teacher-assignments*' => Http::response($this->page([$this->assignment()])),
            self::BASE.'/courses/21/roster' => Http::response($body, $status),
        ]);
    }
}
