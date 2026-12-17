<?php

namespace Tests\Feature\Exams;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\Support\ExamFixtures;
use Tests\Support\IsolatedExamTestCase;

final class DraftPersistenceTest extends IsolatedExamTestCase
{
    use ExamFixtures;

    private const BASE = '/exams/drafts';

    private const HEADER = ['course' => 'course-1', 'subject' => 'subject-1', 'instructions' => 'Inicial'];

    private const QUESTIONS = [
        [
            'prompt' => '¿Cuánto es 2 + 2?', 'type' => 'single_choice', 'options' => ['3', '4'],
            'answer' => '4', 'difficulty' => 'easy', 'points' => 2, 'suggestedPoints' => 1,
            'settings' => ['shuffle' => false], 'explanation' => 'Suma de dos pares',
        ],
        ['prompt' => 'Explica la suma', 'type' => 'short_answer', 'criteria' => ['Explica el procedimiento']],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs($this->examTeachers()['owner']);
    }

    private function createDraft(array $items): string
    {
        $response = $this->post(self::BASE, self::HEADER + ['items' => $items])
            ->assertRedirect()->assertSessionHasNoErrors();

        return $response->headers->get('Location');
    }

    private function readDraft(string $edit): array
    {
        return $this->get($edit)->assertOk()->inertiaProps('draft');
    }

    public function test_empty_draft_can_be_edited_reordered_and_resubmitted_without_a_bank(): void
    {
        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries) {
            $queries[] = $query->sql;
        });
        $edit = $this->createDraft([]);
        $empty = $this->readDraft($edit);
        $this->assertSame([], $empty['items']);
        $resource = self::BASE.'/'.$empty['id'];
        $header = ['instructions' => 'Revisar', 'date' => '2027-01-15', 'duration' => 45] + self::HEADER;
        $this->put($resource, $header + ['items' => self::QUESTIONS])->assertRedirect($edit)->assertSessionHasNoErrors();
        $saved = $this->readDraft($edit);
        $this->assertCount(2, $saved['items']);
        foreach (self::QUESTIONS as $index => $question) {
            foreach ($question as $key => $value) {
                $this->assertEquals($value, $saved['items'][$index][$key]);
            }
        }
        $ids = array_column($saved['items'], 'id');
        $this->assertCount(2, array_unique($ids));
        $items = [
            ['id' => $ids[1], 'prompt' => 'Describe el cálculo'] + self::QUESTIONS[1],
            ['id' => $ids[0]] + self::QUESTIONS[0],
        ];
        foreach ([1, 2] as $attempt) {
            $this->put($resource, $header + ['items' => $items])->assertRedirect($edit)->assertSessionHasNoErrors();
            $draft = $this->readDraft($edit);
            foreach ($header as $key => $value) {
                $this->assertSame($value, $draft[$key]);
            }
            $this->assertSame(array_reverse($ids), array_column($draft['items'], 'id'));
            $this->assertSame(array_column($items, 'prompt'), array_column($draft['items'], 'prompt'));
        }

        $list = $this->get(self::BASE)->assertOk()->inertiaProps('drafts');
        $this->assertSame([$empty['id']], array_column($list, 'id'));
        $this->assertNotEmpty($queries);
        $this->assertDoesNotMatchRegularExpression('/bank|banco|\\bquestions\\b/i', implode("\n", $queries));
        Http::assertNothingSent();
    }

    public function test_failure_after_header_write_rolls_back_header_and_items(): void
    {
        $edit = $this->createDraft(self::QUESTIONS);
        $before = $this->readDraft($edit);
        $triggered = false;
        DB::listen(function (QueryExecuted $query) use (&$triggered) {
            if (! $triggered && preg_match('/^\s*update\b/i', $query->sql)
                && in_array('Cambio interrumpido', $query->bindings, true)) {
                $triggered = true;
                throw new RuntimeException('Synthetic write fault');
            }
        });
        $items = self::QUESTIONS;
        foreach ($items as $index => $item) {
            $items[$index]['id'] = $before['items'][$index]['id'];
        }
        config()->set('app.debug', false);
        $response = $this->from($edit)->put(self::BASE.'/'.$before['id'], [
            'instructions' => 'Cambio interrumpido', 'items' => array_reverse($items),
        ] + self::HEADER);
        $this->assertTrue($triggered);
        if ($response->isRedirect()) {
            $response->assertRedirect($edit)->assertSessionHasErrors();
        } else {
            $response->assertServerError()->assertDontSee('Synthetic write fault');
        }
        $this->assertSame($before, $this->readDraft($edit));
        Http::assertNothingSent();
    }
}
