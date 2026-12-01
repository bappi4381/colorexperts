<?php

namespace App\Filament\Pages\Concerns;

/**
 * Shared nested-tree helpers for drag-and-drop builders (menu, pricing).
 *
 * @property list<array<string, mixed>> $items
 * @property bool $isDirty
 */
trait HandlesNestedTree
{
    public function moveUp(string $key): void
    {
        $this->moveAmongSiblings($key, -1);
    }

    public function moveDown(string $key): void
    {
        $this->moveAmongSiblings($key, 1);
    }

    /**
     * @param  list<array{key: string, parent_key: ?string}>  $order
     */
    public function reorderFromSortable(array $order): void
    {
        $this->applySortableOrder($order);

        if ($this->abortSortableReorderIfInvalid()) {
            return;
        }

        $this->isDirty = true;
    }

    /**
     * @param  list<array{key: string, parent_key: ?string}>  $order
     */
    protected function applySortableOrder(array $order): void
    {
        $keyed = collect($this->items)->keyBy('key');
        $updated = [];

        foreach ($order as $position => $row) {
            $key = $row['key'] ?? null;

            if ($key === null || ! $keyed->has($key)) {
                continue;
            }

            $item = $keyed->get($key);
            $parentKey = $row['parent_key'] ?? null;

            if ($parentKey === '' || $parentKey === 'null') {
                $parentKey = null;
            }

            $item['parent_key'] = $parentKey;
            $item['sort_order'] = $position;
            $updated[] = $item;
        }

        foreach ($keyed as $key => $item) {
            if (collect($updated)->contains(fn (array $row): bool => $row['key'] === $key)) {
                continue;
            }

            $updated[] = $item;
        }

        $this->items = array_values($updated);
    }

    /**
     * Return true to stop the reorder (subclass should reload tree / notify).
     */
    protected function abortSortableReorderIfInvalid(): bool
    {
        return false;
    }

    /**
     * @return list<string>
     */
    protected function collectDescendantKeys(string $key): array
    {
        $keys = [];

        foreach ($this->items as $item) {
            if (($item['parent_key'] ?? null) !== $key) {
                continue;
            }

            $keys[] = $item['key'];
            $keys = array_merge($keys, $this->collectDescendantKeys($item['key']));
        }

        return $keys;
    }

    protected function moveAmongSiblings(string $key, int $direction): void
    {
        $item = $this->itemByKey($key);

        if ($item === null) {
            return;
        }

        $siblings = $this->siblingKeys($item['parent_key'] ?? null);
        $position = array_search($key, $siblings, true);

        if ($position === false) {
            return;
        }

        $target = $position + $direction;

        if ($target < 0 || $target >= count($siblings)) {
            return;
        }

        $swapKey = $siblings[$target];
        $a = $this->indexOfKey($key);
        $b = $this->indexOfKey($swapKey);

        if ($a === null || $b === null) {
            return;
        }

        $sortA = $this->items[$a]['sort_order'];
        $this->items[$a]['sort_order'] = $this->items[$b]['sort_order'];
        $this->items[$b]['sort_order'] = $sortA;
        $this->isDirty = true;
    }

    /**
     * @return list<string>
     */
    protected function siblingKeys(?string $parentKey): array
    {
        return collect($this->items)
            ->filter(fn (array $item): bool => ($item['parent_key'] ?? null) === $parentKey)
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();
    }

    protected function indexOfKey(string $key): ?int
    {
        foreach ($this->items as $index => $item) {
            if ($item['key'] === $key) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function itemByKey(string $key): ?array
    {
        $index = $this->indexOfKey($key);

        return $index === null ? null : $this->items[$index];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    protected function levelFor(array $item): int
    {
        $level = 1;
        $parentKey = $item['parent_key'] ?? null;
        $guard = 0;

        while ($parentKey !== null && $guard < 20) {
            $level++;
            $parent = $this->itemByKey($parentKey);
            $parentKey = $parent['parent_key'] ?? null;
            $guard++;
        }

        return $level;
    }

    protected function reindexSortOrders(): void
    {
        $grouped = collect($this->items)->groupBy(fn (array $item): string => (string) ($item['parent_key'] ?? 'root'));

        foreach ($grouped as $rows) {
            $sorted = $rows->sortBy('sort_order')->values();

            foreach ($sorted as $position => $item) {
                $index = $this->indexOfKey($item['key']);

                if ($index !== null) {
                    $this->items[$index]['sort_order'] = $position;
                }
            }
        }
    }
}
