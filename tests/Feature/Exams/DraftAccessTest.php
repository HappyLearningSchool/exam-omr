<?php

namespace Tests\Feature\Exams;

use App\Modules\InstitutionalAccess\TeacherLink;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ExamFixtures;
use Tests\Support\IsolatedExamTestCase;

final class DraftAccessTest extends IsolatedExamTestCase
{
    use ExamFixtures;

    private const BASE = '/exams/drafts';

    private const FORM = [
        'course' => 'course-1', 'subject' => 'subject-1',
        'items' => [['prompt' => 'Contenido privado', 'type' => 'short_answer']],
    ];

    private array $teachers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->teachers = $this->examTeachers();
    }

    private function ownDraft(): array
    {
        $created = $this->actingAs($this->teachers['owner'])->post(self::BASE, self::FORM)
            ->assertRedirect()->assertSessionHasNoErrors();

        return $this->get($created->headers->get('Location'))->assertOk()->inertiaProps('draft');
    }

    public function test_visitors_cannot_access_any_draft_route(): void
    {
        foreach ([self::BASE, self::BASE.'/create', self::BASE.'/1/edit'] as $path) {
            $this->get($path)->assertRedirectToRoute('login');
        }
        $this->post(self::BASE, self::FORM)->assertRedirectToRoute('login');
        $this->put(self::BASE.'/1', self::FORM)->assertRedirectToRoute('login');
    }

    public static function excludedTeachers(): iterable
    {
        foreach (['revokedUser', 'revokedLink', 'otherSchool', 'unlinked'] as $role) {
            yield $role => [$role];
        }
    }

    #[DataProvider('excludedTeachers')]
    public function test_invalid_teacher_context_is_forbidden(string $role): void
    {
        $this->actingAs($this->teachers[$role]);
        $this->get(self::BASE)->assertForbidden();
        $this->get(self::BASE.'/create')->assertForbidden();
        $this->post(self::BASE, self::FORM)->assertForbidden();
    }

    public function test_existing_session_loses_access_after_teacher_link_revocation(): void
    {
        $draft = $this->ownDraft();
        TeacherLink::where('user_id', $this->teachers['owner']->id)->update(['revoked_at' => now()]);
        $resource = self::BASE.'/'.$draft['id'];
        $this->get($resource.'/edit')->assertForbidden()->assertDontSee('Contenido privado');
        $this->put($resource, ['items' => $draft['items']] + self::FORM)->assertForbidden();
    }

    public function test_foreign_and_missing_drafts_are_hidden_on_direct_requests(): void
    {
        $draft = $this->ownDraft();
        $this->actingAs($this->teachers['colleague']);
        $this->get(self::BASE)->assertOk()->assertDontSee('Contenido privado')
            ->assertInertia(fn ($page) => $page->where('drafts', []));
        config()->set('app.debug', false);
        foreach ([$draft['id'], 999999] as $id) {
            $resource = self::BASE.'/'.$id;
            $this->get($resource.'/edit')->assertNotFound()->assertDontSee('Contenido privado');
            $this->put($resource, ['instructions' => 'Cambio ajeno', 'items' => $draft['items']] + self::FORM)
                ->assertNotFound()->assertDontSee('Contenido privado');
        }
        $this->actingAs($this->teachers['owner']);
        $this->assertSame($draft, $this->get(self::BASE.'/'.$draft['id'].'/edit')->assertOk()->inertiaProps('draft'));
    }

    public function test_owner_and_unauthorized_context_cannot_be_submitted(): void
    {
        $this->actingAs($this->teachers['owner']);
        $this->post(self::BASE, ['owner_id' => $this->teachers['colleague']->id] + self::FORM)
            ->assertRedirect()->assertSessionHasErrors('owner_id');
        $this->post(self::BASE, ['subject' => 'unauthorized'] + self::FORM)->assertForbidden();
        $this->get(self::BASE)->assertOk()->assertInertia(fn ($page) => $page->where('drafts', []));
        $this->actingAs($this->teachers['colleague'])->get(self::BASE)->assertOk()
            ->assertInertia(fn ($page) => $page->where('drafts', []));
    }

    public function test_an_item_cannot_be_moved_between_drafts_even_for_the_same_owner(): void
    {
        $first = $this->ownDraft();
        $second = $this->ownDraft();
        $this->assertNotSame($first['id'], $second['id']);
        $items = [$first['items'][0], $second['items'][0]];
        $this->put(self::BASE.'/'.$first['id'], ['items' => $items] + self::FORM)
            ->assertRedirect()->assertSessionHasErrors('items.1.id');
        foreach ([$first, $second] as $draft) {
            $this->assertSame($draft, $this->get(self::BASE.'/'.$draft['id'].'/edit')->assertOk()->inertiaProps('draft'));
        }
    }
}
