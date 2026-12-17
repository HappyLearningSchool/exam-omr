<?php

namespace App\Modules\Exams;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final readonly class DraftPolicy
{
    public function __construct(private DraftContext $context) {}

    public function forTeacher(User $actor): array
    {
        return $this->context->forTeacher($actor);
    }

    public function owned(array $context): Builder
    {
        return ExamDraft::query()
            ->whereBelongsTo($context['actor'], 'owner')
            ->whereBelongsTo($context['institution'], 'institution')
            ->where(function (Builder $query) use ($context) {
                foreach ($context['pairs'] as $pair) {
                    $query->orWhere(['course' => $pair['course'], 'subject' => $pair['subject']]);
                }
            });
    }

    public function authorizePair(array $context, string $course, string $subject): void
    {
        foreach ($context['pairs'] as $pair) {
            if ($course === $pair['course'] && $subject === $pair['subject']) {
                return;
            }
        }
        abort(403);
    }
}
