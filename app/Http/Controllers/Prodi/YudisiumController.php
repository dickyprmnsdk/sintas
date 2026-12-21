<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\Registration;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengelolaan Yudisium: everyone who registered for yudisium in the
 * Sekprodi's programs, with verification and decree status. Periods are
 * opened in Periode Seminar/Sidang, verification happens in Verifikasi
 * Pendaftaran, and decrees in SK Kelulusan.
 */
class YudisiumController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $programIds = $request->user()->managedProgramIds(Role::Sekprodi);

        $participants = Registration::query()
            ->whereHas('activityPeriod', fn ($query) => $query
                ->where('type', ApprovalStage::Yudisium)
                ->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds)))
            ->when($search !== '', fn ($query) => $query->whereHas('thesis.student', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%")))
            ->with(['activityPeriod:id,name', 'thesis.student:id,nim,name', 'graduationDecision'])
            ->latest('submitted_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Registration $registration): array => [
                'id' => $registration->id,
                'student' => [
                    'name' => $registration->thesis->student->name,
                    'nim' => $registration->thesis->student->nim,
                ],
                'thesis_title' => $registration->thesis->title,
                'period' => $registration->activityPeriod->name,
                'status' => $registration->status->value,
                'decree_number' => $registration->graduationDecision?->decree_number,
                'is_graduated' => $registration->graduationDecision?->published_at !== null,
            ]);

        return Inertia::render('prodi/yudisium/index', [
            'participants' => $participants,
            'filters' => $request->filters(),
        ]);
    }
}
