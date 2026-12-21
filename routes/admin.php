<?php

use App\Enums\Feature;
use App\Http\Controllers\Admin\AcademicPeriodController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DocumentTypeController;
use App\Http\Controllers\Admin\LecturerController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NumberingSequenceController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudyProgramController;
use App\Http\Controllers\Admin\SyncController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkflowController;
use Illuminate\Support\Facades\Route;

/*
| Master data and system menus. Every route checks the `{action}-{feature}`
| permission of what it does (r- read, c- create, u- update, d- delete);
| bulk deletes are registered before their resource and need the delete
| permission too.
*/

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('users', [UserController::class, 'index'])->middleware(Feature::Users->middleware())->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->middleware(Feature::Users->middleware(Feature::Create))->name('users.create');
    Route::post('users', [UserController::class, 'store'])->middleware(Feature::Users->middleware(Feature::Create))->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware(Feature::Users->middleware(Feature::Update))->name('users.edit');
    Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])->middleware(Feature::Users->middleware(Feature::Update))->name('users.update');
    Route::delete('users', [UserController::class, 'destroyMany'])->middleware(Feature::Users->middleware(Feature::Delete))->name('users.destroy-many');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware(Feature::Users->middleware(Feature::Delete))->name('users.destroy');

    Route::get('roles', [RoleController::class, 'index'])->middleware(Feature::Roles->middleware())->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->middleware(Feature::Roles->middleware(Feature::Create))->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->middleware(Feature::Roles->middleware(Feature::Create))->name('roles.store');
    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->middleware(Feature::Roles->middleware(Feature::Update))->name('roles.edit');
    Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update'])->middleware(Feature::Roles->middleware(Feature::Update))->name('roles.update');
    Route::delete('roles', [RoleController::class, 'destroyMany'])->middleware(Feature::Roles->middleware(Feature::Delete))->name('roles.destroy-many');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware(Feature::Roles->middleware(Feature::Delete))->name('roles.destroy');

    Route::get('permissions', [PermissionController::class, 'index'])->middleware(Feature::Permissions->middleware())->name('permissions.index');
    Route::post('permissions', [PermissionController::class, 'store'])->middleware(Feature::Permissions->middleware(Feature::Create))->name('permissions.store');
    Route::match(['put', 'patch'], 'permissions/{permission}', [PermissionController::class, 'update'])->middleware(Feature::Permissions->middleware(Feature::Update))->name('permissions.update');
    Route::delete('permissions', [PermissionController::class, 'destroyMany'])->middleware(Feature::Permissions->middleware(Feature::Delete))->name('permissions.destroy-many');
    Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->middleware(Feature::Permissions->middleware(Feature::Delete))->name('permissions.destroy');

    Route::get('menus', [MenuController::class, 'index'])->middleware(Feature::Menus->middleware())->name('menus.index');
    Route::post('menus', [MenuController::class, 'store'])->middleware(Feature::Menus->middleware(Feature::Create))->name('menus.store');
    Route::match(['put', 'patch'], 'menus/{menu}', [MenuController::class, 'update'])->middleware(Feature::Menus->middleware(Feature::Update))->name('menus.update');
    Route::delete('menus', [MenuController::class, 'destroyMany'])->middleware(Feature::Menus->middleware(Feature::Delete))->name('menus.destroy-many');
    Route::delete('menus/{menu}', [MenuController::class, 'destroy'])->middleware(Feature::Menus->middleware(Feature::Delete))->name('menus.destroy');

    Route::get('workflows', [WorkflowController::class, 'index'])->middleware(Feature::Workflows->middleware())->name('workflows.index');
    Route::get('workflows/create', [WorkflowController::class, 'create'])->middleware(Feature::Workflows->middleware(Feature::Create))->name('workflows.create');
    Route::post('workflows', [WorkflowController::class, 'store'])->middleware(Feature::Workflows->middleware(Feature::Create))->name('workflows.store');
    Route::get('workflows/{workflow}/edit', [WorkflowController::class, 'edit'])->middleware(Feature::Workflows->middleware(Feature::Update))->name('workflows.edit');
    Route::match(['put', 'patch'], 'workflows/{workflow}', [WorkflowController::class, 'update'])->middleware(Feature::Workflows->middleware(Feature::Update))->name('workflows.update');
    Route::delete('workflows', [WorkflowController::class, 'destroyMany'])->middleware(Feature::Workflows->middleware(Feature::Delete))->name('workflows.destroy-many');
    Route::delete('workflows/{workflow}', [WorkflowController::class, 'destroy'])->middleware(Feature::Workflows->middleware(Feature::Delete))->name('workflows.destroy');

    Route::get('documents', [DocumentTypeController::class, 'index'])->middleware(Feature::Documents->middleware())->name('documents.index');
    Route::post('documents', [DocumentTypeController::class, 'store'])->middleware(Feature::Documents->middleware(Feature::Create))->name('documents.store');
    Route::match(['put', 'patch'], 'documents/{document_type}', [DocumentTypeController::class, 'update'])->middleware(Feature::Documents->middleware(Feature::Update))->name('documents.update');
    Route::delete('documents', [DocumentTypeController::class, 'destroyMany'])->middleware(Feature::Documents->middleware(Feature::Delete))->name('documents.destroy-many');
    Route::delete('documents/{document_type}', [DocumentTypeController::class, 'destroy'])->middleware(Feature::Documents->middleware(Feature::Delete))->name('documents.destroy');

    Route::get('sequences', [NumberingSequenceController::class, 'index'])->middleware(Feature::Sequences->middleware())->name('sequences.index');
    Route::post('sequences', [NumberingSequenceController::class, 'store'])->middleware(Feature::Sequences->middleware(Feature::Create))->name('sequences.store');
    Route::match(['put', 'patch'], 'sequences/{sequence}', [NumberingSequenceController::class, 'update'])->middleware(Feature::Sequences->middleware(Feature::Update))->name('sequences.update');
    Route::delete('sequences', [NumberingSequenceController::class, 'destroyMany'])->middleware(Feature::Sequences->middleware(Feature::Delete))->name('sequences.destroy-many');
    Route::delete('sequences/{sequence}', [NumberingSequenceController::class, 'destroy'])->middleware(Feature::Sequences->middleware(Feature::Delete))->name('sequences.destroy');

    Route::get('study-programs', [StudyProgramController::class, 'index'])->middleware(Feature::StudyPrograms->middleware())->name('study-programs.index');
    Route::post('study-programs', [StudyProgramController::class, 'store'])->middleware(Feature::StudyPrograms->middleware(Feature::Create))->name('study-programs.store');
    Route::match(['put', 'patch'], 'study-programs/{study_program}', [StudyProgramController::class, 'update'])->middleware(Feature::StudyPrograms->middleware(Feature::Update))->name('study-programs.update');
    Route::delete('study-programs', [StudyProgramController::class, 'destroyMany'])->middleware(Feature::StudyPrograms->middleware(Feature::Delete))->name('study-programs.destroy-many');
    Route::delete('study-programs/{study_program}', [StudyProgramController::class, 'destroy'])->middleware(Feature::StudyPrograms->middleware(Feature::Delete))->name('study-programs.destroy');

    Route::get('academic-periods', [AcademicPeriodController::class, 'index'])->middleware(Feature::AcademicPeriods->middleware())->name('academic-periods.index');
    Route::post('academic-periods', [AcademicPeriodController::class, 'store'])->middleware(Feature::AcademicPeriods->middleware(Feature::Create))->name('academic-periods.store');
    Route::match(['put', 'patch'], 'academic-periods/{academic_period}', [AcademicPeriodController::class, 'update'])->middleware(Feature::AcademicPeriods->middleware(Feature::Update))->name('academic-periods.update');
    Route::post('academic-periods/{academic_period}/activate', [AcademicPeriodController::class, 'activate'])->middleware(Feature::AcademicPeriods->middleware(Feature::Update))->name('academic-periods.activate');
    Route::delete('academic-periods', [AcademicPeriodController::class, 'destroyMany'])->middleware(Feature::AcademicPeriods->middleware(Feature::Delete))->name('academic-periods.destroy-many');
    Route::delete('academic-periods/{academic_period}', [AcademicPeriodController::class, 'destroy'])->middleware(Feature::AcademicPeriods->middleware(Feature::Delete))->name('academic-periods.destroy');

    Route::get('students', [StudentController::class, 'index'])->middleware(Feature::Students->middleware())->name('students.index');

    Route::get('lecturers', [LecturerController::class, 'index'])->middleware(Feature::Lecturers->middleware())->name('lecturers.index');
    Route::post('lecturers', [LecturerController::class, 'store'])->middleware(Feature::Lecturers->middleware(Feature::Create))->name('lecturers.store');
    Route::match(['put', 'patch'], 'lecturers/{lecturer}', [LecturerController::class, 'update'])->middleware(Feature::Lecturers->middleware(Feature::Update))->name('lecturers.update');
    Route::delete('lecturers', [LecturerController::class, 'destroyMany'])->middleware(Feature::Lecturers->middleware(Feature::Delete))->name('lecturers.destroy-many');
    Route::delete('lecturers/{lecturer}', [LecturerController::class, 'destroy'])->middleware(Feature::Lecturers->middleware(Feature::Delete))->name('lecturers.destroy');

    Route::get('sync', [SyncController::class, 'index'])->middleware(Feature::Syncs->middleware())->name('sync.index');
    Route::post('sync', [SyncController::class, 'store'])->middleware(Feature::Syncs->middleware(Feature::Create))->name('sync.store');

    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware(Feature::Activities->middleware())->name('audit-logs.index');
});
