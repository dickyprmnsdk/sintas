<?php

use App\Http\Controllers\Supervision\DraftController;
use App\Http\Controllers\Supervision\DraftReviewController;
use App\Http\Controllers\Supervision\FileController;
use App\Http\Controllers\Supervision\MessageController;
use App\Http\Controllers\Supervision\StageApprovalController;
use Illuminate\Support\Facades\Route;

/*
| Supervision chat actions shared by students and lecturers. Access is
| decided per conversation by ConversationPolicy, not by account role.
*/

Route::middleware(['auth', 'verified'])->prefix('supervision')->name('supervision.')->group(function () {
    Route::post('conversations/{conversation}/messages', [MessageController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('messages.store');
    Route::delete('conversations/{conversation}/messages/{message}', [MessageController::class, 'destroy'])
        ->scopeBindings()
        ->name('messages.destroy');
    Route::post('conversations/{conversation}/drafts', [DraftController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('drafts.store');
    Route::delete('document-versions/{document_version}', [DraftController::class, 'destroy'])
        ->name('drafts.destroy');
    Route::post('conversations/{conversation}/drafts/{document_version}/reviews', [DraftReviewController::class, 'store'])
        ->name('drafts.review');
    Route::post('conversations/{conversation}/approvals', [StageApprovalController::class, 'store'])
        ->name('approvals.store');

    Route::get('messages/{message}/attachment', [FileController::class, 'attachment'])->name('files.attachment');
    Route::get('document-versions/{document_version}/download', [FileController::class, 'document'])->name('files.document');
    Route::get('document-versions/{document_version}/presentation', [FileController::class, 'presentation'])->name('files.presentation');
});
