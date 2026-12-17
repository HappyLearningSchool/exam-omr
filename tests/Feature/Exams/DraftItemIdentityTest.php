<?php

namespace Tests\Feature\Exams;

use App\Modules\Exams\ExamDraft;
use Tests\Support\ExamFixtures;
use Tests\Support\IsolatedExamTestCase;

final class DraftItemIdentityTest extends IsolatedExamTestCase
{
    use ExamFixtures;

    public function test_noncanonical_item_id_is_rejected_or_normalized_without_a_server_error(): void
    {
        $this->actingAs($this->examTeachers()['owner']);
        $header = ['course' => 'course-1', 'subject' => 'subject-1'];
        $question = ['type' => 'short_answer', 'prompt' => 'Inicial'];
        $this->post('/exams/drafts', $header + ['items' => [$question]])->assertStatus(303);

        $draft = ExamDraft::sole();
        $before = $draft->form();
        $id = $before['items'][0]['id'];
        $edit = "/exams/drafts/{$draft->id}/edit";
        $response = $this->from($edit)->put("/exams/drafts/{$draft->id}", $header + [
            'items' => [['id' => '+'.$id, 'prompt' => 'Editada'] + $question],
        ]);

        $after = $draft->fresh()->form();
        $this->assertSame([$id], array_column($after['items'], 'id'));
        $response->assertRedirect($edit);
        if (session()->has('errors')) {
            $response->assertSessionHasErrors('items.0.id');
            $this->assertSame($before, $after);
            $this->assertDatabaseCount('exam_draft_events', 1);
        } else {
            $response->assertStatus(303);
            $this->assertSame('Editada', $after['items'][0]['prompt']);
            $this->assertDatabaseCount('exam_draft_events', 2);
        }
    }
}
