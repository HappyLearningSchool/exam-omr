<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\ExamDraftController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\RequireInstitutionalAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));
Route::view('/login', 'login')->name('login');
Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:10,1');
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth');

Route::middleware(['auth', RequireInstitutionalAccess::class])->prefix('exams/drafts')
    ->controller(ExamDraftController::class)->group(function () {
        Route::get('/', 'index')->name('drafts.index');
        Route::get('/create', 'edit')->name('drafts.create');
        Route::post('/', 'save')->name('drafts.store');
        Route::get('/{draft}/edit', 'edit')->whereNumber('draft')->name('drafts.edit');
        Route::put('/{draft}', 'save')->whereNumber('draft')->name('drafts.update');
    });

Route::middleware(['auth', RequireInstitutionalAccess::class])->prefix('academic')->group(function (): void {
    Route::get('/assignments', [AcademicController::class, 'assignments'])->name('academic.assignments');
    Route::get('/offers/{offering}/roster', [AcademicController::class, 'roster'])->where('offering', '[1-9][0-9]{0,39}');
    Route::post('/offers/{offering}/roster-snapshots', [AcademicController::class, 'snapshot'])->where('offering', '[1-9][0-9]{0,39}');
});
