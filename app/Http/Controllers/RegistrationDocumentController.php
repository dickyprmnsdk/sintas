<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\RegistrationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Registration files live on the private disk; only the student who
 * registered, a Sekprodi of the program, or an administrator may download.
 */
class RegistrationDocumentController extends Controller
{
    public function download(Request $request, RegistrationDocument $registrationDocument): StreamedResponse
    {
        $registration = $registrationDocument->registration()->with(['thesis.student', 'activityPeriod'])->firstOrFail();
        $user = $request->user();

        $isOwner = $registration->thesis->student->user_id === $user->id;
        $isSekprodi = $user->hasRole(Role::Sekprodi->value)
            && $user->managesProgram(Role::Sekprodi, $registration->activityPeriod->study_program_id);

        abort_unless($isOwner || $isSekprodi || $user->hasRole(Role::Admin->value), 403);

        return Storage::disk('local')->download($registrationDocument->file_path, $registrationDocument->original_name);
    }
}
