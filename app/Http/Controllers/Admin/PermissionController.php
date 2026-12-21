<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyPermissionsRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StorePermissionRequest;
use App\Models\Menu;
use App\Models\Permission;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\PermissionRegistrar;

/**
 * Manajemen Akses: the permissions roles can be given. Permissions checked by
 * the application's code keep their name and feature; administrators may add
 * permissions for menus they create.
 */
class PermissionController extends Controller
{
    /**
     * List permissions with the menu feature they belong to.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('feature', 'like', "%{$search}%")))
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Permission $permission): array => [
                'id' => $permission->id,
                'title' => $permission->title,
                'name' => $permission->name,
                'feature' => $permission->feature,
                'is_system' => $permission->isSystem(),
            ]);

        return Inertia::render('admin/permissions/index', [
            'permissions' => $permissions,
            'filters' => $request->filters(),
            'features' => $this->featureOptions(),
        ]);
    }

    public function store(StorePermissionRequest $request, AuditLogger $audit): RedirectResponse
    {
        $permission = Permission::query()->create([...$request->validated(), 'guard_name' => 'web']);

        $this->forgetCache();
        $audit->record('permission.created', $permission, $permission->name, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.permissionCreated']);

        return back();
    }

    /**
     * Update a permission. Only the title of a permission used by the code
     * may change, so routes keep working.
     */
    public function update(StorePermissionRequest $request, Permission $permission, AuditLogger $audit): RedirectResponse
    {
        $permission->fill($permission->isSystem() ? $request->safe()->only(['title']) : $request->validated());

        $changes = $audit->changesOf($permission);
        $permission->save();

        $this->forgetCache();
        $audit->record('permission.updated', $permission, $permission->name, $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.permissionUpdated']);

        return back();
    }

    public function destroy(Permission $permission, AuditLogger $audit): RedirectResponse
    {
        $this->ensureDeletable([$permission]);
        $this->delete($permission, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.permissionDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyPermissionsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $permissions = Permission::query()->whereKey($request->ids())->get();

        $this->ensureDeletable($permissions->all());

        DB::transaction(fn () => $permissions->each(fn (Permission $permission) => $this->delete($permission, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.permissionsDeleted']);

        return back();
    }

    /**
     * @param  array<int, Permission>  $permissions
     */
    private function ensureDeletable(array $permissions): void
    {
        $locked = array_filter($permissions, fn (Permission $permission): bool => $permission->isSystem());

        if ($locked !== []) {
            throw ValidationException::withMessages([
                'ids' => __('validation.custom.permissions_in_code', [
                    'permissions' => implode(', ', array_map(fn (Permission $permission): string => $permission->name, $locked)),
                ]),
            ]);
        }
    }

    private function delete(Permission $permission, AuditLogger $audit): void
    {
        $audit->record('permission.deleted', $permission, $permission->name, [
            'feature' => $permission->feature,
            'title' => $permission->title,
        ]);

        $permission->delete();
        $this->forgetCache();
    }

    private function forgetCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Menu features a permission can belong to, labelled in the current locale.
     *
     * @return list<array{value: string, label: string}>
     */
    private function featureOptions(): array
    {
        $locale = app()->getLocale();

        return array_values(Menu::query()->ordered()->get()
            ->unique('permission')
            ->map(fn (Menu $menu): array => [
                'value' => $menu->permission,
                'label' => "{$menu->titleFor($locale)} ({$menu->permission})",
            ])
            ->all());
    }
}
