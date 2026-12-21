<?php

use App\Enums\Feature;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RegistrationDocumentController;
use App\Http\Controllers\RegistrationPresentationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('registrations/documents/{registration_document}', [RegistrationDocumentController::class, 'download'])->name('registrations.documents.download');
    Route::post('registrations/{registration}/presentation', [RegistrationPresentationController::class, 'store'])->middleware('throttle:20,1')->name('registrations.presentation.store');
    Route::get('registrations/{registration}/presentation', [RegistrationPresentationController::class, 'download'])->name('registrations.presentation.download');

    Route::middleware(Feature::Notifications->middleware())->group(function () {
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::delete('notifications', [NotificationController::class, 'destroyMany'])->name('notifications.destroy-many');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
require __DIR__.'/prodi.php';
require __DIR__.'/dosen.php';
require __DIR__.'/mahasiswa.php';
require __DIR__.'/supervision.php';
