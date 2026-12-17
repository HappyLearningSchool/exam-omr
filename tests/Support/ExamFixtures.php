<?php

namespace Tests\Support;

use App\Models\User;
use App\Modules\Exams\DraftContext;
use App\Modules\InstitutionalAccess\Institution;
use App\Modules\InstitutionalAccess\TeacherLink;

trait ExamFixtures
{
    /** @return array<string, User> */
    protected function examTeachers(): array
    {
        config()->set('cuaderno.institution_code', 'exam-test');
        $school = Institution::create(['code' => 'exam-test', 'name' => 'Escuela de prueba']);
        $other = Institution::create(['code' => 'other-test', 'name' => 'Otra escuela']);

        $teachers = [];
        $pairs = [];
        foreach (['owner', 'colleague', 'revokedUser', 'revokedLink', 'otherSchool', 'unlinked'] as $index => $role) {
            $user = User::factory()->institutional()->create([
                'access_status' => $role === 'revokedUser' ? 'revoked' : 'active',
            ]);
            $teachers[$role] = $user;
            if ($role === 'unlinked') {
                continue;
            }

            $link = TeacherLink::create([
                'user_id' => $user->id,
                'institution_id' => $role === 'otherSchool' ? $other->id : $school->id,
                'external_teacher_id' => (string) ($index + 1),
                'verified_at' => now(),
                'revoked_at' => $role === 'revokedLink' ? now() : null,
            ]);
            $pairs[$link->id] = [['course' => 'course-1', 'subject' => 'subject-1']];
        }

        $this->app->instance(DraftContext::class, new DraftContext($pairs));

        return $teachers;
    }
}
