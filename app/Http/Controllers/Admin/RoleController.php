<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyRolesRequest;
use App\Http\Requests\Admin\DestroyRoleRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Menu;
use App\Models\Role;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * List roles, built-in ones first, with their number of accounts.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount(['users', 'permissions'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('label', 'like', "%{$search}%")))
            ->orderByRaw('label is not null')
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Role $role): array => [
                'id' => $role->id,
                ...$role->toSummary(),
                'users_count' => $role->users_count,
                'permissions_count' => (int) $role->getAttribute('permissions_count'),
            ]);

        return Inertia::render('admin/roles/index', [
            'roles' => $roles,
            'filters' => $request->filters(),
        ]);
    }

    /**
     * Show the form for adding a role.
     */
    public function create(): Response
    {
        return Inertia::render('admin/roles/form', [
            'role' => null,
            'features' => Menu::permissionGroups(app()->getLocale()),
        ]);
    }

    /**
     * Add a role with the permissions it grants.
     */
    public function store(StoreRoleRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit): void {
            $role = new Role([
                'name' => $request->roleName(),
                'label' => $request->validated('label'),
                'description' => $request->validated('description'),
                'guard_name' => 'web',
            ]);
            $role->save();

            $role->syncPermissions($request->permissions());

            $audit->record('role.created', $role, $role->displayName(), [
                'name' => $role->name,
                'permissions' => $request->permissions(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.roleCreated']);

        return to_route('admin.roles.index');
    }

    /**
     * Show the form for a role's permissions, and for an added role also its
     * name and description.
     */
    public function edit(Role $role): Response
    {
        $role->loadCount('users')->load('permissions:id,name');

        return Inertia::render('admin/roles/form', [
            'role' => [
                'id' => $role->id,
                ...$role->toSummary(),
                'users_count' => $role->users_count,
                'permissions' => $role->permissions->pluck('name')->values(),
            ],
            'features' => Menu::permissionGroups(app()->getLocale()),
        ]);
    }

    /**
     * Save a role. Its machine name never changes, so accounts keep it.
     */
    public function update(UpdateRoleRequest $request, Role $role, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $role, $audit): void {
            if (! $role->isSystem()) {
                $role->fill([
                    'label' => $request->validated('label'),
                    'description' => $request->validated('description'),
                ]);

                $changes = $audit->changesOf($role);

                if ($changes !== []) {
                    $role->save();
                    $audit->record('role.updated', $role, $role->displayName(), $changes);
                }
            }

            $before = $role->permissions->pluck('name')->sort()->values()->all();

            $role->syncPermissions($request->permissions());

            $after = $role->fresh()?->permissions->pluck('name')->sort()->values()->all() ?? [];

            if ($before !== $after) {
                $audit->record('role.permissions_updated', $role, $role->name, [
                    'granted' => array_values(array_diff($after, $before)),
                    'revoked' => array_values(array_diff($before, $after)),
                ]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.roleUpdated']);

        return to_route('admin.roles.index');
    }

    /**
     * Delete an added role that no account holds any more.
     */
    public function destroy(DestroyRoleRequest $request, Role $role, AuditLogger $audit): RedirectResponse
    {
        $this->delete($role, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.roleDeleted']);

        return back();
    }

    /**
     * Delete the ticked roles. Built-in roles and roles still held by an
     * account are refused as a whole, so nothing is deleted half-way.
     */
    public function destroyMany(BulkDestroyRolesRequest $request, AuditLogger $audit): RedirectResponse
    {
        $roles = Role::query()->whereKey($request->ids())->withCount('users')->get();

        $blocked = $roles->filter(fn (Role $role): bool => $role->isSystem() || $role->users_count > 0);

        if ($blocked->isNotEmpty()) {
            throw ValidationException::withMessages([
                'ids' => __('validation.custom.roles_not_deletable', [
                    'roles' => $blocked->map(fn (Role $role): string => $role->displayName())->implode(', '),
                ]),
            ]);
        }

        DB::transaction(fn () => $roles->each(fn (Role $role) => $this->delete($role, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.rolesDeleted']);

        return back();
    }

    private function delete(Role $role, AuditLogger $audit): void
    {
        DB::transaction(function () use ($role, $audit): void {
            $audit->record('role.deleted', $role, $role->displayName(), [
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->values()->all(),
            ]);

            $role->delete();
        });
    }
}
