<?php

use App\Enums\Feature;
use App\Http\Controllers\Prodi\ActivityPeriodController;
use App\Http\Controllers\Prodi\ExaminationResultController;
use App\Http\Controllers\Prodi\ExaminerAssignmentController;
use App\Http\Controllers\Prodi\GraduationDecisionController;
use App\Http\Controllers\Prodi\MonitoringController;
use App\Http\Controllers\Prodi\RegistrationController;
use App\Http\Controllers\Prodi\RequirementRuleController;
use App\Http\Controllers\Prodi\RoomController;
use App\Http\Controllers\Prodi\RubricController;
use App\Http\Controllers\Prodi\ScheduleController;
use App\Http\Controllers\Prodi\SupervisorAssignmentController;
use App\Http\Controllers\Prodi\TitleChangeController;
use App\Http\Controllers\Prodi\TitleSubmissionController;
use App\Http\Controllers\Prodi\YudisiumController;
use Illuminate\Support\Facades\Route;

/*
| Study-program management menus for Sekprodi and Kaprodi. Each route is
| guarded by the permission of the action it will perform; program scope
| is checked by policies once the feature is built.
*/

Route::middleware(['auth', 'verified'])->prefix('prodi')->name('prodi.')->group(function () {
    Route::get('title-submissions', [TitleSubmissionController::class, 'index'])->middleware(Feature::TitleApprovals->middleware())->name('title-submissions.index');
    Route::post('title-submissions/{title_submission}/decide', [TitleSubmissionController::class, 'decide'])->middleware(Feature::TitleApprovals->middleware('decide'))->name('title-submissions.decide');
    Route::post('theses/{thesis}/title-change', [TitleChangeController::class, 'store'])->middleware(Feature::TitleApprovals->middleware('decide'))->name('title-changes.store');

    Route::get('supervisor-assignments', [SupervisorAssignmentController::class, 'index'])->middleware(Feature::SupervisorAssignments->middleware())->name('supervisor-assignments.index');
    Route::post('supervisor-assignments/{thesis}', [SupervisorAssignmentController::class, 'store'])->middleware(Feature::SupervisorAssignments->middleware('assign'))->name('supervisor-assignments.store');

    Route::get('examiner-assignments', [ExaminerAssignmentController::class, 'index'])->middleware(Feature::ExaminerAssignments->middleware())->name('examiner-assignments.index');
    Route::post('examiner-assignments/{thesis}', [ExaminerAssignmentController::class, 'store'])->middleware(Feature::ExaminerAssignments->middleware('assign'))->name('examiner-assignments.store');

    Route::get('monitoring', [MonitoringController::class, 'index'])->middleware(Feature::Monitorings->middleware())->name('monitoring.index');

    Route::get('activity-periods', [ActivityPeriodController::class, 'index'])->middleware(Feature::ActivityPeriods->middleware())->name('activity-periods.index');
    Route::post('activity-periods', [ActivityPeriodController::class, 'store'])->middleware(Feature::ActivityPeriods->middleware(Feature::Create))->name('activity-periods.store');
    Route::match(['put', 'patch'], 'activity-periods/{activity_period}', [ActivityPeriodController::class, 'update'])->middleware(Feature::ActivityPeriods->middleware(Feature::Update))->name('activity-periods.update');
    Route::delete('activity-periods/{activity_period}', [ActivityPeriodController::class, 'destroy'])->middleware(Feature::ActivityPeriods->middleware(Feature::Delete))->name('activity-periods.destroy');

    Route::get('registrations', [RegistrationController::class, 'index'])->middleware(Feature::Registrations->middleware())->name('registrations.index');
    Route::post('registrations/{registration}/decide', [RegistrationController::class, 'decide'])->middleware(Feature::Registrations->middleware('verify'))->name('registrations.decide');

    Route::get('schedules', [ScheduleController::class, 'index'])->middleware(Feature::Schedules->middleware())->name('schedules.index');
    Route::put('schedules/registrations/{registration}', [ScheduleController::class, 'store'])->middleware(Feature::Schedules->middleware(Feature::Create))->name('schedules.store');
    Route::post('schedules/{schedule}/publish', [ScheduleController::class, 'publish'])->middleware(Feature::Schedules->middleware(Feature::Update))->name('schedules.publish');

    Route::get('rubrics', [RubricController::class, 'index'])->middleware(Feature::Rubrics->middleware())->name('rubrics.index');
    Route::post('rubrics', [RubricController::class, 'store'])->middleware(Feature::Rubrics->middleware(Feature::Create))->name('rubrics.store');
    Route::delete('rubrics/{rubric}', [RubricController::class, 'destroy'])->middleware(Feature::Rubrics->middleware(Feature::Delete))->name('rubrics.destroy');

    Route::get('examination-results', [ExaminationResultController::class, 'index'])->middleware(Feature::ExaminationResults->middleware())->name('examination-results.index');
    Route::get('examination-results/{schedule}/minutes', [ExaminationResultController::class, 'minutes'])->middleware(Feature::ExaminationResults->middleware())->name('examination-results.minutes');
    Route::post('examination-results/{schedule}/finalize', [ExaminationResultController::class, 'finalize'])->middleware(Feature::ExaminationResults->middleware('finalize'))->name('examination-results.finalize');

    Route::get('rooms', [RoomController::class, 'index'])->middleware(Feature::Rooms->middleware())->name('rooms.index');
    Route::post('rooms', [RoomController::class, 'store'])->middleware(Feature::Rooms->middleware(Feature::Create))->name('rooms.store');
    Route::match(['put', 'patch'], 'rooms/{room}', [RoomController::class, 'update'])->middleware(Feature::Rooms->middleware(Feature::Update))->name('rooms.update');
    Route::delete('rooms', [RoomController::class, 'destroyMany'])->middleware(Feature::Rooms->middleware(Feature::Delete))->name('rooms.destroy-many');
    Route::delete('rooms/{room}', [RoomController::class, 'destroy'])->middleware(Feature::Rooms->middleware(Feature::Delete))->name('rooms.destroy');

    Route::get('requirement-rules', [RequirementRuleController::class, 'index'])->middleware(Feature::RequirementRules->middleware())->name('requirement-rules.index');
    Route::post('requirement-rules/{study_program}', [RequirementRuleController::class, 'store'])->middleware(Feature::RequirementRules->middleware(Feature::Create))->name('requirement-rules.store');

    Route::get('yudisium', [YudisiumController::class, 'index'])->middleware(Feature::Yudisiums->middleware())->name('yudisium.index');

    Route::get('graduation-decisions', [GraduationDecisionController::class, 'index'])->middleware(Feature::GraduationDecisions->middleware())->name('graduation-decisions.index');
    Route::post('graduation-decisions', [GraduationDecisionController::class, 'store'])->middleware(Feature::GraduationDecisions->middleware(Feature::Create))->name('graduation-decisions.store');
    Route::post('graduation-decisions/{graduation_decision}/publish', [GraduationDecisionController::class, 'publish'])->middleware(Feature::GraduationDecisions->middleware(Feature::Update))->name('graduation-decisions.publish');
    Route::delete('graduation-decisions/{graduation_decision}', [GraduationDecisionController::class, 'destroy'])->middleware(Feature::GraduationDecisions->middleware(Feature::Delete))->name('graduation-decisions.destroy');
});
