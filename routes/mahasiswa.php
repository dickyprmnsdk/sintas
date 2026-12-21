<?php

use App\Enums\Feature;
use App\Http\Controllers\Mahasiswa\DocumentController;
use App\Http\Controllers\Mahasiswa\EligibilityController;
use App\Http\Controllers\Mahasiswa\RegistrationController;
use App\Http\Controllers\Mahasiswa\RevisionController;
use App\Http\Controllers\Mahasiswa\TitleSubmissionController;
use App\Http\Controllers\Supervision\ChatController;
use Illuminate\Support\Facades\Route;

/*
| Student menus. Every page only shows the signed-in student's own data.
*/

Route::middleware(['auth', 'verified'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('eligibility', [EligibilityController::class, 'show'])->middleware(Feature::Eligibilities->middleware())->name('eligibility.show');
    Route::get('title', [TitleSubmissionController::class, 'show'])->middleware(Feature::TitleSubmissions->middleware())->name('title.show');
    Route::post('title', [TitleSubmissionController::class, 'store'])->middleware(Feature::TitleSubmissions->middleware(Feature::Create))->name('title.store');

    Route::get('supervision', [ChatController::class, 'student'])->middleware(Feature::StudentSupervisions->middleware())->name('supervision.show');

    Route::get('documents', [DocumentController::class, 'index'])->middleware(Feature::MyDocuments->middleware())->name('documents.index');

    Route::get('proposal-seminar', [RegistrationController::class, 'show'])->defaults('type', 'proposal_seminar')->middleware(Feature::ProposalSeminars->middleware())->name('proposal-seminar.show');

    Route::get('final-defense', [RegistrationController::class, 'show'])->defaults('type', 'final_defense')->middleware(Feature::FinalDefenses->middleware())->name('final-defense.show');
    Route::post('registrations/{activity_period}', [RegistrationController::class, 'store'])->middleware('throttle:20,1')->name('registrations.store');

    Route::get('revision', [RevisionController::class, 'show'])->middleware(Feature::Revisions->middleware())->name('revision.show');

    Route::get('yudisium', [RegistrationController::class, 'show'])->defaults('type', 'yudisium')->middleware(Feature::StudentYudisiums->middleware())->name('yudisium.show');
});
