<?php

namespace App\Modules\Exams;

use App\Models\User;
use App\Modules\InstitutionalAccess\Institution;
use App\Modules\InstitutionalAccess\TeacherLink;
use Illuminate\Auth\Access\AuthorizationException;

final readonly class DraftContext
{
    /**
     * @param  array<int, list<array{course: string, subject: string}>>  $pairsByLink  Server-authorized pairs keyed by local teacher link.
     */
    public function __construct(private array $pairsByLink = []) {}

    /**
     * @return array{actor: User, institution: Institution, link: TeacherLink, pairs: list<array{course: string, subject: string}>}
     */
    public function forTeacher(User $user): array
    {
        $actor = User::find($user->getKey());
        $code = config('cuaderno.institution_code');
        if (! $actor?->hasInstitutionalAccess() || ! is_string($code) || $code === '') {
            throw new AuthorizationException;
        }

        $institution = Institution::where('code', $code)->first();
        if (! $institution) {
            throw new AuthorizationException;
        }

        $link = TeacherLink::where('user_id', $actor->id)
            ->where('institution_id', $institution->id)
            ->whereNotNull('verified_at')
            ->whereNull('revoked_at')
            ->first();

        if (! $link || empty($this->pairsByLink[$link->id])) {
            throw new AuthorizationException;
        }

        return [
            'actor' => $actor,
            'institution' => $institution,
            'link' => $link,
            'pairs' => $this->pairsByLink[$link->id],
        ];
    }
}
