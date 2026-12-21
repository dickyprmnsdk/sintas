<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyMenusRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreMenuRequest;
use App\Models\Menu;
use App\Services\Audit\AuditLogger;
use App\Support\MenuIcons;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manajemen Menu: the sidebar, editable without a deploy. A menu shows for
 * users holding `r-{permission}`; disabling it hides it for everyone.
 */
class MenuController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $locale = app()->getLocale();

        $menus = Menu::query()
            ->with('parent')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('title_en', 'like', "%{$search}%")
                ->orWhere('tag', 'like', "%{$search}%")
                ->orWhere('permission', 'like', "%{$search}%")))
            ->orderByRaw('coalesce(parent_id, id)')
            ->orderByRaw('parent_id is not null')
            ->orderBy('sort_order')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Menu $menu): array => [
                'id' => $menu->id,
                'title' => $menu->title,
                'title_en' => $menu->title_en,
                'url' => $menu->url,
                'tag' => $menu->tag,
                'icon' => $menu->icon,
                'permission' => $menu->permission,
                'parent_id' => $menu->parent_id,
                'parent' => $menu->parent?->titleFor($locale),
                'is_enabled' => $menu->is_enabled,
                'sort_order' => $menu->sort_order,
            ]);

        return Inertia::render('admin/menus/index', [
            'menus' => $menus,
            'filters' => $request->filters(),
            'parents' => array_values(Menu::query()->whereNull('parent_id')->ordered()->get()
                ->map(fn (Menu $menu): array => ['id' => $menu->id, 'title' => $menu->titleFor($locale)])
                ->all()),
            'icons' => MenuIcons::NAMES,
        ]);
    }

    public function store(StoreMenuRequest $request, AuditLogger $audit): RedirectResponse
    {
        $menu = Menu::query()->create($request->validated());

        $audit->record('menu.created', $menu, $menu->title, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.menuCreated']);

        return back();
    }

    public function update(StoreMenuRequest $request, Menu $menu, AuditLogger $audit): RedirectResponse
    {
        $menu->fill($request->validated());

        $changes = $audit->changesOf($menu);
        $menu->save();

        $audit->record('menu.updated', $menu, $menu->title, $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.menuUpdated']);

        return back();
    }

    /**
     * Delete a menu. Its submenus are deleted with it.
     */
    public function destroy(Menu $menu, AuditLogger $audit): RedirectResponse
    {
        $this->delete($menu, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.menuDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyMenusRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(fn () => Menu::query()->whereKey($request->ids())->get()
            ->each(fn (Menu $menu) => Menu::query()->whereKey($menu->id)->exists() && $this->delete($menu, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.menusDeleted']);

        return back();
    }

    private function delete(Menu $menu, AuditLogger $audit): bool
    {
        $audit->record('menu.deleted', $menu, $menu->title, [
            'tag' => $menu->tag,
            'children' => $menu->children()->pluck('tag')->all(),
        ]);

        return (bool) $menu->delete();
    }
}
