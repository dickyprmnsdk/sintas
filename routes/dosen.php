<?php

use App\Enums\Feature;
use App\Http\Controllers\Dosen\ApprovalRequestController;
use App\Http\Controllers\Dosen\AssessmentController;
use App\Http\Controllers\Dosen\ScheduleController;
use App\Http\Controllers\Dosen\SupervisionController;
use App\Http\Controllers\Supervision\ChatController;
use Illuminate\Support\Facades\Route;

/*
| Lecturer menus. Access to a specific student, conversation, or grade is
| decided by supervisor/examiner assignments in policies, not by this role.
*/

Route::middleware(['auth', 'verified'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('supervisions', [SupervisionController::class, 'index'])->middleware(Feature::Supervisions->middleware())->name('supervisions.index');

    Route::get('conversations', [ChatController::class, 'lecturer'])->middleware(Feature::Conversations->middleware())->name('conversations.index');

    Route::get('approval-requests', [ApprovalRequestController::class, 'index'])->middleware(Feature::ApprovalRequests->middleware())->name('approval-requests.index');

    Route::get('schedules', [ScheduleController::class, 'index'])->middleware(Feature::MySchedules->middleware())->name('schedules.index');

    Route::get('assessments', [AssessmentController::class, 'index'])->middleware(Feature::Assessments->middleware())->name('assessments.index');
    Route::put('assessments/{schedule}', [AssessmentController::class, 'store'])->middleware(Feature::Assessments->middleware(Feature::Create))->name('assessments.store');
});
