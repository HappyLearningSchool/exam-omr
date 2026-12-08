<?php

namespace App\Modules\AcademicIntegration;

use App\Models\User;
use App\Modules\InstitutionalAccess\AccountAccessLock;
use App\Modules\InstitutionalAccess\Institution;
use App\Modules\InstitutionalAccess\TeacherLink;
use Illuminate\Support\Facades\DB;

final class AcademicIntegration
{
    public function __construct(private readonly CuadernoClient $client) {}

    public function assignments(User $user): array
    {
        $link = $this->link($user);
        $assignments = $this->activeAssignments($link);
        $this->assertCurrentLink($link, $this->link($user));

        return array_map($this->publicAssignment(...), $assignments);
    }

    public function roster(User $user, string $offering): array
    {
        $link = $this->link($user);
        $assignment = $this->authorizeOffering($link, $offering);
        $roster = $this->client->roster($assignment);
        $this->assertCurrentLink($link, $this->link($user));

        return [
            'course_offering_id' => $offering,
            'roster_generated_at' => $roster['generated_at']->format('Y-m-d\TH:i:s.uP'),
            'course_offering' => $roster['course_offering'],
            'students' => $roster['students'],
        ];
    }

    public function snapshot(User $user, string $offering, string $key): array
    {
        $link = $this->link($user);
        $assignment = $this->authorizeOffering($link, $offering);
        $existing = $this->existingSnapshot($link, $assignment, $key);
        $this->assertCurrentLink($link, $this->link($user));
        if ($existing) {
            return [$existing, false];
        }

        $roster = $this->client->roster($assignment);

        $result = DB::transaction(function () use ($user, $link, $assignment, $key, $roster): array {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            }
            AccountAccessLock::acquire(DB::connection(), $user->id);
            $this->assertCurrentLink($link, $this->link($user, lock: true));
            $existing = $this->existingSnapshot($link, $assignment, $key);
            if ($existing) {
                return [$existing, false];
            }

            $snapshot = RosterSnapshot::create([
                'teacher_link_id' => $link->id,
                'teacher_assignment_id' => $assignment['teacher_assignment_id'],
                'course_offering_id' => $assignment['course_offering_id'],
                'operation_key' => $key,
                'roster_generated_at' => $roster['generated_at']->setTimezone(new \DateTimeZone('UTC')),
                'assignment_context' => $this->publicAssignment($assignment),
                'offering_context' => $roster['course_offering'],
            ]);

            foreach ($roster['students'] as $student) {
                $snapshot->entries()->create([
                    'student_id' => $student['student_id'],
                    'enrollment_id' => $student['enrollment_id'],
                    'enrollment_no' => $student['enrollment_no'],
                    'enrollment_status' => $student['enrollment_status'],
                    'source_data' => $student,
                ]);
            }

            return [$snapshot, true];
        }, 3);

        $this->assertCurrentLink($link, $this->link($user));

        return $result;
    }

    private function link(User $user, bool $lock = false): TeacherLink
    {
        if (! User::query()->whereKey($user->id)->first()?->hasInstitutionalAccess()) {
            throw new CuadernoFailure('institutional_access_required', 403);
        }
        $code = config('cuaderno.institution_code');
        if (! is_string($code) || $code === '') {
            throw new CuadernoFailure('cuaderno_unconfigured', 503);
        }
        $institutionId = Institution::where('code', $code)->value('id');
        if ($lock && DB::connection()->getDriverName() === 'pgsql') {
            $id = DB::scalar('select lock_active_teacher_link(?, ?)', [$institutionId, $user->id]);

            return ($id === null ? null : TeacherLink::find($id))
                ?? throw new CuadernoFailure('teacher_link_required', 403);
        }
        $link = TeacherLink::where('user_id', $user->id)->where('institution_id', $institutionId)
            ->whereNotNull('verified_at')->whereNull('revoked_at')
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();

        return $link ?? throw new CuadernoFailure('teacher_link_required', 403);
    }

    private function assertCurrentLink(TeacherLink $original, TeacherLink $current): void
    {
        if ($original->id !== $current->id || $original->external_teacher_id !== $current->external_teacher_id) {
            throw new CuadernoFailure('teacher_link_changed', 403);
        }
    }

    private function activeAssignments(TeacherLink $link): array
    {
        return array_values(array_filter($this->client->assignments($link->external_teacher_id),
            static fn (array $assignment): bool => $assignment['status'] === 'active'));
    }

    private function authorizeOffering(TeacherLink $link, string $offering): array
    {
        $matches = array_values(array_filter($this->activeAssignments($link),
            static fn (array $assignment): bool => $assignment['course_offering_id'] === $offering));

        return match (count($matches)) {
            0 => throw new CuadernoFailure('offering_forbidden', 403),
            1 => $matches[0],
            default => throw new CuadernoFailure('assignment_conflict', 409),
        };
    }

    private function publicAssignment(array $assignment): array
    {
        return array_intersect_key($assignment, array_flip([
            'teacher_assignment_id', 'course_offering_id', 'status', 'course_offering',
        ]));
    }

    private function existingSnapshot(TeacherLink $link, array $assignment, string $key): ?RosterSnapshot
    {
        $snapshot = RosterSnapshot::where('teacher_link_id', $link->id)->where('operation_key', $key)->first();
        if ($snapshot && ($snapshot->course_offering_id !== $assignment['course_offering_id']
            || $snapshot->teacher_assignment_id !== $assignment['teacher_assignment_id'])) {
            throw new CuadernoFailure('operation_key_conflict', 409);
        }

        return $snapshot;
    }
}
