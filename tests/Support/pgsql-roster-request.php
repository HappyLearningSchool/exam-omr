<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\PostgresAuditSchema;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

[$script, $userId, $operationKey, $barrier, $worker] = $argv;
$schema = getenv('OMR_PG_AUDIT_SCHEMA');
if (! $schema || ! getenv('OMR_PG_AUDIT_URL')) {
    exit(2);
}

config([
    'app.key' => 'base64:'.base64_encode(str_repeat('t', 32)),
    'app.debug' => false,
    'session.driver' => 'array',
    'cuaderno.url' => 'https://cuaderno.example.test/api',
    'cuaderno.token' => '7|mock-token',
    'cuaderno.institution_code' => 'audit',
]);

$offer = [
    'id' => 21, 'status' => 'active',
    'subject' => ['id' => 1, 'name' => 'Fixture'],
    'section' => ['id' => 14, 'name' => 'Fixture'],
    'grade' => ['id' => 6, 'name' => 'Fixture'],
    'academic_year' => ['id' => 26, 'name' => 'Fixture'],
];
Http::preventStrayRequests()->fake([
    'https://cuaderno.example.test/api/integrations/omr/teacher-assignments*' => Http::response([
        'data' => [[
            'teacher_assignment_id' => 11, 'course_offering_id' => 21, 'teacher_id' => 7,
            'status' => 'active', 'course_offering' => $offer,
        ]],
        'meta' => ['page' => 1, 'per_page' => 100, 'has_more' => false],
    ]),
    'https://cuaderno.example.test/api/integrations/omr/courses/21/roster' => function () use ($barrier, $worker, $offer) {
        touch($barrier.DIRECTORY_SEPARATOR.$worker);
        $other = $barrier.DIRECTORY_SEPARATOR.($worker === 'a' ? 'b' : 'a');
        $deadline = microtime(true) + 10;
        while (! is_file($other)) {
            if (microtime(true) >= $deadline) {
                throw new RuntimeException('The other request did not reach the roster barrier.');
            }
            usleep(20_000);
            clearstatcache(true, $other);
        }

        return Http::response(['data' => [
            'course_offering' => $offer, 'roster_generated_at' => '2026-12-07T12:00:00.123456Z',
            'students' => [[
                'student_id' => 31, 'enrollment_id' => 41, 'enrollment_no' => '00042',
                'name' => 'Fixture', 'last_name' => 'Student', 'student_active' => false,
                'enrollment_status' => 'active', 'enrolled_at' => '2027-01-10', 'ended_at' => null, 'end_reason' => null,
            ]],
            'meta' => ['total' => 1],
        ]]);
    },
]);

try {
    PostgresAuditSchema::configure(getenv('OMR_PG_AUDIT_URL'), $schema);
    PostgresAuditSchema::verify($schema);
    DB::selectOne("select set_config('application_name', ?, false)", [$schema]);
    if (getenv('OMR_PG_AUDIT_RUNTIME') === '1') {
        DB::statement('SET ROLE "'.$schema.'_runtime"');
    }
    Auth::guard('web')->setUser(User::findOrFail($userId));
    $readOnly = $operationKey === 'during-suspension-read';
    $request = Request::create($readOnly ? '/academic/offers/21/roster' : '/academic/offers/21/roster-snapshots', $readOnly ? 'GET' : 'POST', server: [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_IDEMPOTENCY_KEY' => $operationKey,
    ]);
    $response = $app->make(Kernel::class)->handle($request);
    echo json_encode(['status' => $response->getStatusCode(), 'payload' => json_decode($response->getContent(), true)], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    fwrite(STDERR, $error::class.PHP_EOL);
    exit(1);
}
