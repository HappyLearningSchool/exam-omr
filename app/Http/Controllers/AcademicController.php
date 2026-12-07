<?php

namespace App\Http\Controllers;

use App\Modules\AcademicIntegration\AcademicIntegration;
use App\Modules\AcademicIntegration\CuadernoFailure;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class AcademicController extends Controller
{
    public function __construct(private readonly AcademicIntegration $academic) {}

    public function assignments(Request $request): JsonResponse
    {
        return $this->respond(fn () => response()->json(['data' => $this->academic->assignments($request->user())]));
    }

    public function roster(Request $request, string $offering): JsonResponse
    {
        return $this->respond(fn () => response()->json(['data' => $this->academic->roster($request->user(), $offering)]));
    }

    public function snapshot(Request $request, string $offering): JsonResponse
    {
        $key = $request->header('Idempotency-Key');
        if (! is_string($key) || ! preg_match('/\A[A-Za-z0-9_-]{1,100}\z/', $key)) {
            return response()->json(['error' => 'invalid_idempotency_key'], 422)
                ->header('Cache-Control', 'no-store, private');
        }

        return $this->respond(function () use ($request, $offering, $key): JsonResponse {
            [$snapshot, $created] = $this->academic->snapshot($request->user(), $offering, $key);

            return response()->json(['data' => [
                'id' => $snapshot->id,
                'course_offering_id' => $snapshot->course_offering_id,
                'roster_generated_at' => $snapshot->roster_generated_at->toISOString(),
                'count' => $snapshot->entries()->count(),
            ]], $created ? 201 : 200);
        });
    }

    private function respond(Closure $operation): JsonResponse
    {
        try {
            $response = $operation();
        } catch (CuadernoFailure $failure) {
            $response = response()->json(['error' => $failure->reason], $failure->localStatus);
        } catch (QueryException) {
            // SQL bindings can contain student names and enrollment data.
            Log::error('academic_storage_failure');
            $response = response()->json(['error' => 'academic_storage_failure'], 503);
        }

        return $response->header('Cache-Control', 'no-store, private');
    }
}
