<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveExamDraftRequest;
use App\Modules\Exams\ExamDraftService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final readonly class ExamDraftController
{
    public function __construct(private ExamDraftService $service) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Exams/Index', ['drafts' => $this->service->listing($request->user())]);
    }

    public function edit(Request $request, ?string $draft = null): Response
    {
        return Inertia::render('Exams/Edit', $this->service->editor($request->user(), $draft));
    }

    public function save(SaveExamDraftRequest $request, ?string $draft = null): RedirectResponse
    {
        try {
            $saved = $this->service->save($request->user(), $request->validated(), $draft);
        } catch (ModelNotFoundException|HttpExceptionInterface $error) {
            throw $error;
        } catch (RuntimeException $error) {
            logger()->error('Exam draft write failed', ['actor' => $request->user()->id, 'exception' => $error::class]);

            return back(303)->withErrors(['draft' => 'No se pudo guardar el borrador. Inténtalo de nuevo.']);
        }

        return redirect()->route('drafts.edit', ['draft' => $saved->id], 303);
    }
}
