<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyLecturersRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreLecturerRequest;
use App\Http\Requests\Admin\UpdateLecturerRequest;
use App\Models\Lecturer;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LecturerController extends Controller
{
    /**
     * List lecturers; manual ones are created and edited in a dialog.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $lecturers = Lecturer::query()
            ->with('studyProgram:id,name,level')
            ->withExists('supervisorAssignments')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nip', 'like', "%{$search}%")
                ->orWhere('nidn', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Lecturer $lecturer): array => [
                'id' => $lecturer->id,
                'name' => $lecturer->name,
                'nip' => $lecturer->nip,
                'nidn' => $lecturer->nidn,
                'study_program_id' => $lecturer->study_program_id,
                'study_program' => $lecturer->studyProgram === null
                    ? null
                    : $lecturer->studyProgram->level->value.' '.$lecturer->studyProgram->name,
                'has_account' => $lecturer->user_id !== null,
                'is_synced' => $lecturer->sevima_id !== null,
                'is_deletable' => ! $lecturer->getAttribute('supervisor_assignments_exists'),
            ]);

        return Inertia::render('admin/lecturers/index', [
            'lecturers' => $lecturers,
            'filters' => $request->filters(),
            'studyPrograms' => StudyProgram::query()
                ->orderBy('level')
                ->orderBy('name')
                ->get()
                ->map(fn (StudyProgram $studyProgram): array => [
                    'id' => $studyProgram->id,
                    'name' => $studyProgram->level->value.' '.$studyProgram->name,
                ]),
        ]);
    }

    /**
     * Add a lecturer that is not (yet) available from SEVIMA.
     */
    public function store(StoreLecturerRequest $request, AuditLogger $audit): RedirectResponse
    {
        $lecturer = Lecturer::create($request->validated());
        $this->linkExistingAccount($lecturer);
        $audit->record('lecturer.created', $lecturer, $lecturer->name, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.lecturerCreated']);

        return back();
    }

    /**
     * Update a manually entered lecturer. Synced lecturers are read-only
     * because SEVIMA would overwrite the change on the next sync.
     */
    public function update(UpdateLecturerRequest $request, Lecturer $lecturer, AuditLogger $audit): RedirectResponse
    {
        $lecturer->fill($request->validated());
        $changes = $audit->changesOf($lecturer);
        $lecturer->save();
        $this->linkExistingAccount($lecturer);
        $audit->record('lecturer.updated', $lecturer, $lecturer->name, $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.lecturerUpdated']);

        return back();
    }

    /**
     * Link an existing account whose NIP/NIDN username matches, so a
     * lecturer account created in User Management finds its lecturer data.
     */
    private function linkExistingAccount(Lecturer $lecturer): void
    {
        if ($lecturer->user_id !== null) {
            return;
        }

        $usernames = array_values(array_filter([$lecturer->nip, $lecturer->nidn]));

        if ($usernames === []) {
            return;
        }

        $user = User::query()
            ->whereIn('username', array_map(Str::lower(...), $usernames))
            ->whereDoesntHave('lecturer')
            ->first();

        if ($user !== null) {
            $user->assignRole(Role::Dosen->value);
            $lecturer->user()->associate($user)->save();
        }
    }

    /**
     * Delete a lecturer who never supervised anyone. Their account, if any,
     * stays and is only unlinked.
     */
    public function destroy(Lecturer $lecturer, AuditLogger $audit): RedirectResponse
    {
        $this->ensureDeletable([$lecturer]);
        $this->delete($lecturer, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.lecturerDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyLecturersRequest $request, AuditLogger $audit): RedirectResponse
    {
        $lecturers = Lecturer::query()->whereKey($request->ids())->get();

        $this->ensureDeletable($lecturers->all());

        DB::transaction(fn () => $lecturers->each(fn (Lecturer $lecturer) => $this->delete($lecturer, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.lecturersDeleted']);

        return back();
    }

    /**
     * @param  array<int, Lecturer>  $lecturers
     */
    private function ensureDeletable(array $lecturers): void
    {
        $blocked = array_filter($lecturers, fn (Lecturer $lecturer): bool => $lecturer->supervisorAssignments()->exists());

        if ($blocked !== []) {
            throw ValidationException::withMessages([
                'ids' => __('validation.custom.lecturers_in_use', [
                    'lecturers' => implode(', ', array_map(fn (Lecturer $lecturer): string => $lecturer->name, $blocked)),
                ]),
            ]);
        }
    }

    private function delete(Lecturer $lecturer, AuditLogger $audit): void
    {
        $audit->record('lecturer.deleted', $lecturer, $lecturer->name, ['nip' => $lecturer->nip]);

        $lecturer->delete();
    }
}
