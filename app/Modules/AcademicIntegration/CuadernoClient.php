<?php

namespace App\Modules\AcademicIntegration;

use DateTimeImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use stdClass;
use Throwable;

final class CuadernoClient
{
    public static function identifier(mixed $value): string
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/\A[1-9][0-9]{0,39}\z/', (string) $value)) {
            throw CuadernoFailure::invalidResponse();
        }

        return (string) $value;
    }

    public function assignments(string $teacher): array
    {
        $assignments = [];
        $previousId = '0';
        for ($page = 1; $page <= config('cuaderno.max_assignment_pages'); $page++) {
            $payload = $this->get('integrations/omr/teacher-assignments', ['teacher_id' => $teacher, 'page' => $page]);
            $rows = $payload->data ?? null;
            $more = $payload->meta->has_more ?? null;
            if (! is_array($rows) || count($rows) > 100 || ! is_bool($more)
                || ($more && count($rows) !== 100) || ($page > 1 && $rows === [])
                || ($payload->meta->page ?? null) !== $page || ($payload->meta->per_page ?? null) !== 100) {
                throw CuadernoFailure::invalidResponse();
            }
            foreach ($rows as $row) {
                if (! $row instanceof stdClass) {
                    throw CuadernoFailure::invalidResponse();
                }
                $row = (array) $row;
                $id = self::identifier($row['teacher_assignment_id'] ?? null);
                if ((strlen($id) <=> strlen($previousId) ?: strcmp($id, $previousId)) <= 0
                    || self::identifier($row['teacher_id'] ?? null) !== $teacher
                    || ! in_array($row['status'] ?? null, ['active', 'inactive'], true)) {
                    throw CuadernoFailure::invalidResponse();
                }
                $row['teacher_assignment_id'] = $id;
                $row['teacher_id'] = $teacher;
                $row['course_offering_id'] = self::identifier($row['course_offering_id'] ?? null);
                $row['course_offering'] = $this->offering($row['course_offering'] ?? null, $row['course_offering_id']);
                $assignments[] = $row;
                $previousId = $id;
            }
            if (! $more) {
                return $assignments;
            }
        }

        throw CuadernoFailure::invalidResponse();
    }

    public function roster(array $assignment): array
    {
        $offering = $assignment['course_offering_id'];
        $payload = $this->get("integrations/omr/courses/{$offering}/roster");
        $data = $payload->data ?? null;
        $generatedAt = $data->roster_generated_at ?? null;
        $rows = $data->students ?? null;

        if (! $data instanceof stdClass || ! is_array($rows) || ($data->meta->total ?? null) !== count($rows)
            || ! is_string($generatedAt)
            || ! preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z\z/', $generatedAt)) {
            throw CuadernoFailure::invalidResponse();
        }
        $context = $this->offering($data->course_offering ?? null, $offering);
        foreach (['subject', 'section', 'grade', 'academic_year'] as $reference) {
            if ($context[$reference]['id'] !== $assignment['course_offering'][$reference]['id']) {
                throw new CuadernoFailure('cuaderno_offering_changed', 409);
            }
        }
        try {
            $date = new DateTimeImmutable($generatedAt);
        } catch (\Exception) {
            throw CuadernoFailure::invalidResponse();
        }
        if (DateTimeImmutable::getLastErrors() !== false) {
            throw CuadernoFailure::invalidResponse();
        }
        $studentIds = [];
        $enrollmentIds = [];
        $students = [];
        foreach ($rows as $item) {
            if (! $item instanceof stdClass) {
                throw CuadernoFailure::invalidResponse();
            }
            $row = (array) $item;
            if (! is_string($row['enrollment_no'] ?? null)
                || ! is_string($row['name'] ?? null) || ! is_string($row['last_name'] ?? null)
                || ! is_bool($row['student_active'] ?? null) || ($row['enrollment_status'] ?? null) !== 'active'
                || ! $this->isDate($row['enrolled_at'] ?? null)
                || ! array_key_exists('ended_at', $row) || ($row['ended_at'] !== null && ! $this->isDate($row['ended_at']))
                || ! array_key_exists('end_reason', $row) || ($row['end_reason'] !== null && ! is_string($row['end_reason']))) {
                throw CuadernoFailure::invalidResponse();
            }
            $student = self::identifier($row['student_id'] ?? null);
            $enrollment = self::identifier($row['enrollment_id'] ?? null);
            if (isset($studentIds[$student]) || isset($enrollmentIds[$enrollment])) {
                throw new CuadernoFailure('cuaderno_integrity_conflict', 409);
            }
            $studentIds[$student] = $enrollmentIds[$enrollment] = true;
            $row['student_id'] = $student;
            $row['enrollment_id'] = $enrollment;
            $students[] = array_intersect_key($row, array_flip([
                'student_id', 'enrollment_id', 'enrollment_no', 'name', 'last_name',
                'student_active', 'enrollment_status', 'enrolled_at', 'ended_at', 'end_reason',
            ]));
        }

        return ['generated_at' => $date, 'students' => $students, 'course_offering' => $context];
    }

    private function offering(mixed $value, string $expectedId): array
    {
        if (! $value instanceof stdClass || self::identifier($value->id ?? null) !== $expectedId
            || ! in_array($value->status ?? null, ['active', 'inactive'], true)) {
            throw CuadernoFailure::invalidResponse();
        }
        $context = ['id' => $expectedId, 'status' => $value->status];
        foreach (['subject', 'section', 'grade', 'academic_year'] as $key) {
            $reference = $value->{$key} ?? null;
            if (! $reference instanceof stdClass || ! is_string($reference->name ?? null)) {
                throw CuadernoFailure::invalidResponse();
            }
            $context[$key] = ['id' => self::identifier($reference->id ?? null), 'name' => $reference->name];
        }

        return $context;
    }

    private function isDate(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    private function get(string $path, array $query = []): stdClass
    {
        $url = rtrim((string) config('cuaderno.url'), '/');
        $token = (string) config('cuaderno.token');
        $parts = parse_url($url);
        if (! filter_var($url, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? null) !== 'https'
            || ! str_ends_with($parts['path'] ?? '', '/api')
            || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user'])
            || ! preg_match('/\A[^|\s]+\|[^|\s]+\z/', $token)) {
            throw new CuadernoFailure('cuaderno_unconfigured', 503);
        }

        try {
            $response = Http::withToken($token)->acceptJson()->withoutRedirecting()
                ->connectTimeout((int) config('cuaderno.connect_timeout', 3))
                ->timeout((int) config('cuaderno.timeout', 10))
                ->retry((int) config('cuaderno.attempts', 3), 100, function (Throwable $error): bool {
                    return $error instanceof ConnectionException
                        || ($error instanceof RequestException && in_array($error->response->status(), [429, 500, 502, 503, 504], true));
                }, throw: false)
                ->get($url.'/'.$path, $query);
        } catch (ConnectionException) {
            throw new CuadernoFailure('cuaderno_unreachable', 503);
        }

        if (! $response->successful()) {
            throw match ($response->status()) {
                401 => new CuadernoFailure('cuaderno_credentials_rejected', 502),
                403 => new CuadernoFailure('cuaderno_access_denied', 502),
                404 => new CuadernoFailure('cuaderno_resource_missing', 404),
                409 => new CuadernoFailure('cuaderno_integrity_conflict', 409),
                429, 500, 502, 503, 504 => new CuadernoFailure('cuaderno_unavailable', 503),
                default => CuadernoFailure::invalidResponse(),
            };
        }

        try {
            $payload = json_decode($response->body(), false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (\JsonException) {
            throw CuadernoFailure::invalidResponse();
        }

        return $payload instanceof stdClass ? $payload : throw CuadernoFailure::invalidResponse();
    }
}
