<?php

namespace App\Models;

use App\Enums\Feature;
use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/**
 * A sidebar menu. Top-level menus without a URL group their children; a menu
 * is shown when the user holds `r-{permission}`.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $title
 * @property string $title_en
 * @property string|null $url
 * @property string $tag
 * @property string|null $icon
 * @property string $permission
 * @property bool $is_enabled
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Menu> $children
 * @property-read Collection<int, Permission> $permissions
 * @property-read Menu|null $parent
 */
#[Fillable(['parent_id', 'title', 'title_en', 'url', 'tag', 'icon', 'permission', 'is_enabled', 'sort_order'])]
class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Menu, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The permissions of this menu's feature, for the role form.
     *
     * @return HasMany<Permission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'feature', 'permission')->orderBy('id');
    }

    /**
     * @param  Builder<Menu>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The title in the given locale.
     */
    public function titleFor(string $locale): string
    {
        return $locale === 'en' ? $this->title_en : $this->title;
    }

    /**
     * The permission that shows this menu.
     */
    public function readPermission(): string
    {
        return Feature::Read.'-'.$this->permission;
    }

    /**
     * The relative link of the menu's route, or null for a group or a route
     * that no longer exists.
     */
    public function href(): ?string
    {
        return $this->url !== null && Route::has($this->url) ? route($this->url, [], false) : null;
    }

    /**
     * The enabled menus the user may see, in sidebar order. Groups without a
     * link are dropped when none of their children are visible.
     *
     * @return list<array{title: string, href: string|null, icon: string|null, tag: string, children: list<array{title: string, href: string|null, icon: string|null, tag: string}>}>
     */
    public static function navigationFor(?User $user, string $locale): array
    {
        if ($user === null) {
            return [];
        }

        $menus = self::query()
            ->whereNull('parent_id')
            ->where('is_enabled', true)
            ->ordered()
            ->with(['children' => fn ($query) => $query->where('is_enabled', true)])
            ->get();

        $navigation = [];

        foreach ($menus as $menu) {
            if (! $user->can($menu->readPermission())) {
                continue;
            }

            $children = [];

            foreach ($menu->children as $child) {
                if ($user->can($child->readPermission())) {
                    $children[] = $child->toNavigationItem($locale);
                }
            }

            $href = $menu->href();

            if ($href === null && $children === []) {
                continue;
            }

            $navigation[] = [...$menu->toNavigationItem($locale), 'children' => $children];
        }

        return $navigation;
    }

    /**
     * The feature cards of the role form: every menu in sidebar order with
     * the permissions of its feature. Menus sharing a feature appear once.
     *
     * @return list<array{id: int, title: string, icon: string|null, feature: string, permissions: list<array{name: string, title: string|null}>}>
     */
    public static function permissionGroups(string $locale): array
    {
        $parents = self::query()
            ->whereNull('parent_id')
            ->ordered()
            ->with(['permissions', 'children.permissions'])
            ->get();

        $groups = [];
        $seen = [];

        foreach ($parents as $parent) {
            foreach ([$parent, ...$parent->children] as $menu) {
                if (isset($seen[$menu->permission]) || $menu->permissions->isEmpty()) {
                    continue;
                }

                $seen[$menu->permission] = true;
                $groups[] = [
                    'id' => $menu->id,
                    'title' => $menu->titleFor($locale),
                    'icon' => $menu->icon,
                    'feature' => $menu->permission,
                    'permissions' => array_values($menu->permissions->map(fn (Permission $permission): array => [
                        'name' => $permission->name,
                        'title' => $permission->title,
                    ])->all()),
                ];
            }
        }

        return $groups;
    }

    /**
     * @return array{title: string, href: string|null, icon: string|null, tag: string}
     */
    private function toNavigationItem(string $locale): array
    {
        return [
            'title' => $this->titleFor($locale),
            'href' => $this->href(),
            'icon' => $this->icon,
            'tag' => $this->tag,
        ];
    }
}
