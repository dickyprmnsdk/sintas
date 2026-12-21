<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyUsersRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role as RoleModel;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserProgramScope;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List accounts, optionally filtered by name, email, or username.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $users = User::query()
            ->with(['roles', 'programScopes.studyProgram'])
            ->withExists(['student', 'lecturer'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'must_change_password' => $user->must_change_password,
                'is_deletable' => $this->isDeletable($user, $request->user()),
                'roles' => $user->roles->sortBy(fn (RoleModel $role): array => $role->sortKey())->map(fn (RoleModel $role): array => $role->toSummary())->values(),
                'program_scopes' => $user->programScopes->map(fn (UserProgramScope $scope): array => [
                    'role' => $scope->role->value,
                    'study_program' => $scope->studyProgram->name,
                ])->values(),
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => $request->filters(),
        ]);
    }

    /**
     * Show the form for creating an account.
     */
    public function create(): Response
    {
        return Inertia::render('admin/users/form', [
            'user' => null,
            ...$this->formOptions(),
        ]);
    }

    /**
     * Create an account with an initial password the user must change on first sign-in.
     */
    public function store(StoreUserRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit): void {
            $user = User::create([
                ...$request->safe()->only(['name', 'email', 'username', 'password']),
                'must_change_password' => true,
            ]);

            $this->syncAccess($user, $request);

            $audit->record('user.created', $user, $user->name, [
                'email' => $user->email,
                'username' => $user->username,
                'roles' => $request->validated('roles'),
                'program_scopes' => $this->scopeSummary($request),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.userCreated']);

        return to_route('admin.users.index');
    }

    /**
     * Show the form for editing an account.
     */
    public function edit(User $user): Response
    {
        $user->load(['roles', 'programScopes']);

        return Inertia::render('admin/users/form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'roles' => $user->roles->pluck('name')->values(),
                'kaprodi_program_ids' => $this->scopedProgramIds($user, Role::Kaprodi),
                'sekprodi_program_ids' => $this->scopedProgramIds($user, Role::Sekprodi),
            ],
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update an account; a filled password resets it to a new initial password.
     */
    public function update(UpdateUserRequest $request, User $user, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $user, $audit): void {
            $rolesBefore = $user->getRoleNames()->sort()->values()->all();

            $user->fill($request->safe()->only(['name', 'email', 'username']));
            $changedFields = array_keys($user->getDirty());

            if ($request->filled('password')) {
                $user->fill([
                    'password' => $request->validated('password'),
                    'must_change_password' => true,
                ]);
            }

            $user->save();

            $this->syncAccess($user, $request);

            /* Never log the password itself, only that it was reset. */
            $audit->record('user.updated', $user, $user->name, [
                'changed_fields' => $changedFields,
                'password_reset' => $request->filled('password'),
                'roles_before' => $rolesBefore,
                'roles_after' => $user->getRoleNames()->sort()->values()->all(),
                'program_scopes' => $this->scopeSummary($request),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.userUpdated']);

        return to_route('admin.users.index');
    }

    /**
     * @return array<string, list<int>>
     */
    private function scopeSummary(StoreUserRequest $request): array
    {
        return [
            Role::Kaprodi->value => $request->programIdsFor(Role::Kaprodi),
            Role::Sekprodi->value => $request->programIdsFor(Role::Sekprodi),
        ];
    }

    /**
     * Replace the user's roles and the study programs of their scoped roles.
     */
    private function syncAccess(User $user, StoreUserRequest $request): void
    {
        $user->syncRoles($request->validated('roles'));

        $user->programScopes()->delete();

        foreach (UserProgramScope::SCOPED_ROLES as $role) {
            foreach ($request->programIdsFor($role) as $studyProgramId) {
                $user->programScopes()->create([
                    'study_program_id' => $studyProgramId,
                    'role' => $role,
                ]);
            }
        }
    }

    /**
     * @return list<int>
     */
    private function scopedProgramIds(User $user, Role $role): array
    {
        return array_values($user->programScopes
            ->where('role', $role)
            ->map(fn (UserProgramScope $scope): int => $scope->study_program_id)
            ->all());
    }

    /**
     * @return array{roles: array<int, array{value: string, label: string, description: string|null, is_system: bool}>, studyPrograms: list<array{id: int, name: string, level: string}>, passwordRules: string}
     */
    private function formOptions(): array
    {
        return [
            'roles' => RoleModel::ordered()->map(fn (RoleModel $role): array => [
                'value' => $role->name,
                'label' => $role->displayName(),
                'description' => $role->description,
                'is_system' => $role->isSystem(),
            ])->all(),
            'studyPrograms' => array_values(StudyProgram::query()
                ->orderBy('level')
                ->orderBy('name')
                ->get()
                ->map(fn (StudyProgram $studyProgram): array => [
                    'id' => $studyProgram->id,
                    'name' => $studyProgram->name,
                    'level' => $studyProgram->level->value,
                ])
                ->all()),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ];
    }

    /**
     * Delete an account that is not an administrator, not the current user,
     * and not linked to a student or lecturer (their chats would be lost).
     */
    public function destroy(User $user, AuditLogger $audit): RedirectResponse
    {
        $this->ensureDeletable([$user]);
        $this->delete($user, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.userDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyUsersRequest $request, AuditLogger $audit): RedirectResponse
    {
        $users = User::query()->whereKey($request->ids())->withExists(['student', 'lecturer'])->get();

        $this->ensureDeletable($users->all());

        DB::transaction(fn () => $users->each(fn (User $user) => $this->delete($user, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.usersDeleted']);

        return back();
    }

    private function isDeletable(User $user, ?User $actor): bool
    {
        return ! $user->is($actor)
            && ! $user->hasRole(Role::Admin->value)
            && ! $user->getAttribute('student_exists')
            && ! $user->getAttribute('lecturer_exists');
    }

    /**
     * @param  array<int, User>  $users
     */
    private function ensureDeletable(array $users): void
    {
        $actor = request()->user();
        $blocked = array_filter($users, function (User $user) use ($actor): bool {
            $user->loadExists(['student', 'lecturer']);

            return ! $this->isDeletable($user, $actor);
        });

        if ($blocked !== []) {
            throw ValidationException::withMessages([
                'ids' => __('validation.custom.users_not_deletable', [
                    'users' => implode(', ', array_map(fn (User $user): string => $user->name, $blocked)),
                ]),
            ]);
        }
    }

    private function delete(User $user, AuditLogger $audit): void
    {
        $audit->record('user.deleted', $user, $user->name, [
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values()->all(),
        ]);

        $user->delete();
    }
}
