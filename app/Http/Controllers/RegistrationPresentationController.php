<?php

namespace App\Http\Controllers;

use App\Http\Requests\Mahasiswa\StorePresentationRequest;
use App\Models\Registration;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Presentation slides (PPT) of a proposal seminar or final defense. The
 * student sends them after verification; a new upload replaces the old
 * file. The panel, Sekprodi, and Kaprodi download them from the private disk.
 */
class RegistrationPresentationController extends Controller
{
    public function store(StorePresentationRequest $request, Registration $registration, AuditLogger $audit): RedirectResponse
    {
        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw new RuntimeException('Expected a single presentation file.');
        }

        $path = $file->store("theses/{$registration->thesis_id}/presentations", 'local');

        if ($path === false) {
            throw new RuntimeException('The presentation could not be stored.');
        }

        $previousPath = $registration->presentation_path;

        $registration->update([
            'presentation_path' => $path,
            'presentation_name' => $file->getClientOriginalName(),
            'presentation_size' => (int) $file->getSize(),
            'presentation_uploaded_at' => CarbonImmutable::now(),
        ]);

        if ($previousPath !== null) {
            Storage::disk('local')->delete($previousPath);
        }

        $audit->record('presentation.uploaded', $registration, "{$registration->thesis->student->nim} · {$registration->activityPeriod->type->value}", [
            'replaced' => $previousPath !== null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.presentationUploaded']);

        return back();
    }

    public function download(Registration $registration): StreamedResponse
    {
        Gate::authorize('downloadPresentation', $registration);

        return Storage::disk('local')->download((string) $registration->presentation_path, (string) $registration->presentation_name);
    }
}
