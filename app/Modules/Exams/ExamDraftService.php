<?php

namespace App\Modules\Exams;

use App\Models\User;
use App\Modules\InstitutionalAccess\AccountAccessLock;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

final readonly class ExamDraftService
{
    public function __construct(private DraftPolicy $policy) {}

    public function listing(User $user): array
    {
        $context = $this->policy->forTeacher($user);

        return $this->policy->owned($context)->latest('updated_at')->latest('id')->get()
            ->map(fn (ExamDraft $draft) => $draft->summary())->all();
    }

    public function editor(User $user, ?string $id = null): array
    {
        $context = $this->policy->forTeacher($user);
        $draft = $id === null ? null : $this->policy->owned($context)->with('items')->findOrFail($id);

        return [
            'draft' => $draft?->form(),
            'contexts' => array_map(fn ($pair) => [
                'course' => $pair['course'],
                'subject' => $pair['subject'],
                'courseLabel' => $pair['courseLabel'] ?? $pair['course'],
                'subjectLabel' => $pair['subjectLabel'] ?? $pair['subject'],
            ], $context['pairs']),
        ];
    }

    public function save(User $user, array $form, ?string $id = null): ExamDraft
    {
        return DB::transaction(function () use ($user, $form, $id) {
            $db = DB::connection();
            AccountAccessLock::acquire($db, $user->id);
            $context = $this->policy->forTeacher($user);
            if ($db->getDriverName() === 'pgsql') {
                $linkId = $db->scalar('select lock_active_teacher_link(?, ?)', [$context['institution']->id, $user->id]);
                abort_unless($linkId !== null && (int) $linkId === $context['link']->id, 403);
            }

            $draft = $id === null ? new ExamDraft : $this->policy->owned($context)->lockForUpdate()->findOrFail($id);
            $this->policy->authorizePair($context, $form['course'], $form['subject']);
            $existingIds = $draft->exists ? $draft->items()->pluck('id')->all() : [];
            try {
                $items = DraftItems::normalize($form['items'], $existingIds);
            } catch (InvalidArgumentException $error) {
                throw ValidationException::withMessages([$error->getMessage() => 'Revisa las preguntas y sus identificadores.']);
            }

            $draft->owner()->associate($context['actor']);
            $draft->institution()->associate($context['institution']);
            $draft->fill(Arr::except($form, 'items'));
            $draft->updated_at = now();
            if (! $draft->save()) {
                throw new RuntimeException('Draft write cancelled');
            }

            // Move existing positions beyond the final range before swapping any pair.
            if ($existingIds !== []) {
                $draft->items()->reorder()->increment('position', count($items));
            }
            $existing = $draft->items->keyBy('id');
            foreach ($items as $data) {
                $item = isset($data['id']) ? $existing->get($data['id']) : new DraftItem;
                $item->draft()->associate($draft);
                $item->content = Arr::except($data, ['id', 'position']);
                $item->position = $data['position'];
                if (! $item->save()) {
                    throw new RuntimeException('Item write cancelled');
                }
            }
            DB::table('exam_draft_events')->insert([
                'draft_id' => $draft->id, 'actor_id' => $user->id,
                'operation' => $id === null ? 'created' : 'updated', 'created_at' => now(),
            ]);

            return $draft;
        });
    }
}
