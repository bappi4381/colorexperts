<?php

namespace App\Services;

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Enums\PageStatus;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MenuService
{
    private const CACHE_TTL_SECONDS = 3600;

    /**
     * @return list<array{
     *     id: int,
     *     type: string,
     *     title: ?string,
     *     url: ?string,
     *     icon: ?string,
     *     badge: ?string,
     *     target: string,
     *     is_mega: bool,
     *     page_id: ?int,
     *     children: list<array>
     * }>
     */
    public function tree(Division|string|null $division, string|MenuLocation $location): array
    {
        $locationValue = $location instanceof MenuLocation ? $location->value : $location;
        $cacheKey = $this->cacheKey($division, $locationValue);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($division, $locationValue): array {
            $menu = $this->resolveMenu($division, $locationValue);

            if ($menu === null || ! $menu->is_active) {
                return [];
            }

            $items = MenuItem::query()
                ->where('menu_id', $menu->id)
                ->where('is_active', true)
                ->with(['page.division'])
                ->orderBy('sort_order')
                ->get();

            $visible = $items->filter(fn (MenuItem $item): bool => $this->isVisibleInMenu($item))->values();

            return $this->buildTree($visible);
        });
    }

    public function forget(Division|string|null $division = null, string|MenuLocation|null $location = null): void
    {
        if ($division === null && $location === null) {
            $this->forgetAll();

            return;
        }

        if ($location === null) {
            foreach (MenuLocation::cases() as $menuLocation) {
                Cache::forget($this->cacheKey($division, $menuLocation->value));
            }

            return;
        }

        $locationValue = $location instanceof MenuLocation ? $location->value : $location;
        Cache::forget($this->cacheKey($division, $locationValue));
    }

    public function forgetAll(): void
    {
        $keys = [];

        $keys[] = $this->cacheKey(null, null);
        foreach (MenuLocation::cases() as $location) {
            $keys[] = $this->cacheKey(null, $location->value);
            $keys[] = $this->cacheKey('shared', $location->value);
        }

        foreach (Division::query()->get(['id', 'slug']) as $division) {
            foreach (MenuLocation::cases() as $location) {
                $keys[] = $this->cacheKey($division, $location->value);
                $keys[] = $this->cacheKey($division->slug, $location->value);
                $keys[] = $this->cacheKey((string) $division->id, $location->value);
            }
        }

        foreach (array_unique($keys) as $key) {
            Cache::forget($key);
        }
    }

    public function cacheKey(Division|string|null $division, ?string $location): string
    {
        return sprintf('menu.tree.%s.%s', $this->divisionKey($division), $location ?? 'all');
    }

    private function divisionKey(Division|string|null $division): string
    {
        if ($division === null) {
            return 'shared';
        }

        if ($division instanceof Division) {
            return $division->slug ?: (string) $division->id;
        }

        return $division === '' ? 'shared' : $division;
    }

    private function resolveMenu(Division|string|null $division, string $location): ?Menu
    {
        $query = Menu::query()->where('location', $location);

        if ($division === null) {
            $query->whereNull('division_id');
        } elseif ($division instanceof Division) {
            $query->where('division_id', $division->id);
        } elseif (is_numeric($division)) {
            $query->where('division_id', (int) $division);
        } else {
            $resolved = Division::query()->where('slug', $division)->first();

            if ($resolved === null) {
                return null;
            }

            $query->where('division_id', $resolved->id);
        }

        return $query->first();
    }

    private function isVisibleInMenu(MenuItem $item): bool
    {
        if (! $item->is_active) {
            return false;
        }

        if ($item->type === MenuItemType::Page) {
            $page = $item->page;

            if ($page === null || $page->trashed()) {
                return false;
            }

            if ($page->status !== PageStatus::Published) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  Collection<int, MenuItem>  $items
     * @return list<array{
     *     id: int,
     *     type: string,
     *     title: ?string,
     *     url: ?string,
     *     icon: ?string,
     *     badge: ?string,
     *     target: string,
     *     is_mega: bool,
     *     page_id: ?int,
     *     children: list<array>
     * }>
     */
    private function buildTree($items, ?int $parentId = null, int $depth = 1): array
    {
        if ($depth > 3) {
            return [];
        }

        return $items
            ->filter(fn (MenuItem $item): bool => $item->parent_id === $parentId)
            ->values()
            ->map(function (MenuItem $item) use ($items, $depth): array {
                $fromPrice = $item->fromPriceBadge();

                return [
                    'id' => $item->id,
                    // Dual-read: expose legacy type/label + is_mega so the current front navbar
                    // and Menu Builder keep working until Slice 2/3 switch consumers.
                    'type' => $item->legacyTypeValue(),
                    'nav_type' => $item->type->value,
                    'title' => $item->resolvedTitle(),
                    'url' => $item->resolvedUrl(),
                    'icon' => $item->icon,
                    'badge' => $item->badge,
                    'target' => $item->target ?: '_self',
                    'is_mega' => $item->isMegaItem(),
                    'show_from_price_badge' => $item->showPrice(),
                    'show_price' => $item->showPrice(),
                    'from_price' => $fromPrice,
                    'page_id' => $item->page_id,
                    'children' => $this->buildTree($items, $item->id, $depth + 1),
                ];
            })
            ->all();
    }
}
