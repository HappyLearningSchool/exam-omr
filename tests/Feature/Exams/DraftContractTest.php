<?php

namespace Tests\Feature\Exams;

use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ExamFixtures;
use Tests\Support\IsolatedExamTestCase;

final class DraftContractTest extends IsolatedExamTestCase
{
    use ExamFixtures;

    private const BASE = '/exams/drafts';

    private const FORM = ['course' => 'course-1', 'subject' => 'subject-1', 'items' => []];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs($this->examTeachers()['owner']);
    }

    public function test_empty_index_and_authorized_creation_context(): void
    {
        $this->get(self::BASE)->assertOk()->assertInertia(fn (Page $page) => $page
            ->component('Exams/Index')->where('drafts', []));
        $this->get(self::BASE.'/create')->assertOk()->assertInertia(fn (Page $page) => $page
            ->component('Exams/Edit')->where('draft', null)->has('contexts', 1)
            ->where('contexts.0.course', 'course-1')->where('contexts.0.subject', 'subject-1'));
    }

    public function test_create_open_update_and_list_own_draft(): void
    {
        $created = $this->post(self::BASE, self::FORM)->assertRedirect()->assertSessionHasNoErrors();
        $edit = $created->headers->get('Location');
        $response = $this->get($edit)->assertOk()->assertInertia(fn (Page $page) => $page
            ->component('Exams/Edit')->has('contexts', 1)->has('draft.id')
            ->where('draft.course', 'course-1')->where('draft.subject', 'subject-1')
            ->where('draft.items', []));
        $id = $response->inertiaProps('draft.id');
        $resource = self::BASE.'/'.$id;
        $created->assertRedirect($resource.'/edit');
        $this->withHeader('X-Inertia', 'true')
            ->put($resource, ['instructions' => 'Leer primero'] + self::FORM)
            ->assertStatus(303)->assertRedirect($edit)->assertSessionHasNoErrors();
        $this->withoutHeader('X-Inertia')->get(self::BASE)->assertOk()
            ->assertInertia(fn (Page $page) => $page->component('Exams/Index')
                ->has('drafts', 1)->where('drafts.0.id', $id)
                ->where('drafts.0.course', 'course-1')->where('drafts.0.subject', 'subject-1')
                ->has('drafts.0.updatedAt'));
    }

    public static function invalidForms(): iterable
    {
        yield 'course' => [['course' => ''], 'course'];
        yield 'subject' => [['subject' => ''], 'subject'];
        yield 'not a list' => [['items' => 'invalid'], 'items'];
        yield 'empty prompt' => [['items' => [['prompt' => '', 'type' => 'short_answer']]], 'items.0.prompt'];
        yield 'missing type' => [['items' => [['prompt' => 'Pregunta']]], 'items.0.type'];
        yield 'points' => [['items' => [['prompt' => 'Pregunta', 'type' => 'short_answer', 'points' => 'abc']]], 'items.0.points'];
    }

    #[DataProvider('invalidForms')]
    public function test_invalid_creation_returns_field_errors_without_saving(array $changes, string $field): void
    {
        $this->from(self::BASE.'/create')->post(self::BASE, $changes + self::FORM)
            ->assertRedirect(self::BASE.'/create')->assertSessionHasErrors($field);
        // Follow the redirect in the same session so Laravel reloads the JSON error bag.
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get(self::BASE.'/create')->assertInertia(fn (Page $page) => $page
            ->component('Exams/Edit')->where('errors', fn ($errors) => filled($errors[$field] ?? null)));
        $this->get(self::BASE)->assertInertia(fn (Page $page) => $page->where('drafts', []));
    }
}
