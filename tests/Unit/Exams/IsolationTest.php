<?php

namespace Tests\Unit\Exams;

use App\Modules\Exams\DraftContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ExamFixtures;
use Tests\Support\IsolatedExamTestCase;

final class IsolationTest extends IsolatedExamTestCase
{
    use ExamFixtures;

    public static function unsafeSettings(): iterable
    {
        yield 'non-testing environment' => ['app.env', 'local'];
        yield 'other connection' => ['database.default', 'pgsql'];
        yield 'driver mismatch' => ['database.connections.sqlite.driver', 'pgsql'];
        yield 'file database' => ['database.connections.sqlite.database', 'fixture.sqlite'];
        yield 'database URL' => ['database.connections.sqlite.url', 'sqlite:///fixture.sqlite'];
        yield 'split reads' => ['database.connections.sqlite.read', []];
        yield 'split writes' => ['database.connections.sqlite.write', []];
        yield 'cached config' => [null, null, true];
        yield 'audit override' => [null, null, false, true];
    }

    #[DataProvider('unsafeSettings')]
    public function test_rejects_simulated_settings_without_using_them(?string $key, mixed $value, bool $cached = false, bool $audit = false): void
    {
        $settings = config()->all();
        if ($key !== null) {
            data_set($settings, $key, $value);
        }

        $this->expectException(LogicException::class);
        self::assertIsolated($settings, $cached, $audit);
    }

    public function test_fixtures_are_local_and_only_verified_teachers_receive_context(): void
    {
        $this->assertSame(['sqlite'], array_keys(config('database.connections')));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('', DB::selectOne('PRAGMA database_list')->file);
        $this->assertSame('array', config('session.driver'));
        $this->assertTrue(Http::preventingStrayRequests());
        $teachers = $this->examTeachers();
        $context = app(DraftContext::class);
        foreach (['owner', 'colleague'] as $role) {
            $data = $context->forTeacher($teachers[$role]);
            $this->assertTrue($teachers[$role]->is($data['actor']));
            $this->assertSame($data['actor']->id, $data['link']->user_id);
            $this->assertSame($data['institution']->id, $data['link']->institution_id);
            $this->assertSame([['course' => 'course-1', 'subject' => 'subject-1']], $data['pairs']);
        }

        foreach (['revokedUser', 'revokedLink', 'otherSchool', 'unlinked'] as $role) {
            try {
                $context->forTeacher($teachers[$role]);
                $this->fail("Unexpected context for {$role}");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        Http::assertNothingSent();
        $this->expectException(AuthorizationException::class);
        (new DraftContext)->forTeacher($teachers['owner']);
    }
}
