<?php

namespace App\Filament\Pages;

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Enums\PageStatus;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page as ContentPage;
use App\Services\DivisionContext;
use App\Services\MenuService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page as FilamentPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * @property Form $addLinkForm
 * @property Form $addLabelForm
 * @property Form $editForm
 */
class MenuBuilder extends FilamentPage implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationGroup = 'Navigation';

    protected static ?string $navigationLabel = 'Menu builder';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.menu-builder';

    protected static ?string $title = 'Division menu builder';

    #[Url]
    public string|int|null $division = null;

    #[Url]
    public string $location = 'main';

    public ?int $menuId = null;

    /**
     * @var list<array<string, mixed>>
     */
    public array $items = [];

    /**
     * @var list<int|string>
     */
    public array $selectedPageIds = [];

    public string $pageSearch = '';

    public bool $isDirty = false;

    public bool $showPreview = false;

    public ?string $editingKey = null;

    /**
     * @var array<string, mixed>
     */
    public array $addLinkData = [];

    /**
     * @var array<string, mixed>
     */
    public array $addLabelData = [];

    /**
     * @var array<string, mixed>
     */
    public array $editData = [];

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Menu::class);
    }

    public function mount(): void
    {
        if ($this->division === null) {
            $current = app(DivisionContext::class)->current();
            $this->division = is_int($current) ? $current : (Division::image()?->id ?? 'shared');
        }

        $this->addLinkForm->fill([
            'title' => '',
            'url' => '',
        ]);
        $this->addLabelForm->fill([
            'title' => '',
        ]);
        $this->editForm->fill([]);

        $this->loadMenu();
    }

    protected function getForms(): array
    {
        return [
            'addLinkForm',
            'addLabelForm',
            'editForm',
        ];
    }

    public function addLinkForm(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Link title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('url')
                    ->label('URL')
                    ->required()
                    ->maxLength(2048)
                    ->helperText('Absolute URL or site path, for example /contact.'),
            ])
            ->statePath('addLinkData');
    }

    public function addLabelForm(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Label title')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Labels group children and have no link.'),
            ])
            ->statePath('addLabelData');
    }

    public function editForm(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Title override')
                    ->maxLength(255)
                    ->helperText('Leave blank to use the page title for page items.'),
                Forms\Components\TextInput::make('icon')
                    ->label('Icon')
                    ->maxLength(255)
                    ->helperText('Optional icon name or class.'),
                Forms\Components\TextInput::make('badge')
                    ->label('Badge text')
                    ->maxLength(255),
                Forms\Components\Toggle::make('target_blank')
                    ->label('Open in new tab'),
                Forms\Components\Toggle::make('is_mega')
                    ->label('Mega menu')
                    ->helperText('Only available for top-level items that have children.')
                    ->visible(fn (): bool => $this->editingLevel() === 1),
                Forms\Components\Toggle::make('show_from_price_badge')
                    ->label('Show from-price badge')
                    ->helperText('Read-only badge from the page’s pricing plan (computed, not stored as a price).')
                    ->visible(fn (): bool => $this->editingItemIsPage()),
            ])
            ->statePath('editData');
    }

    private function editingItemIsPage(): bool
    {
        if ($this->editingKey === null) {
            return false;
        }

        $item = $this->itemByKey($this->editingKey);

        return ($item['type'] ?? null) === MenuItemType::Page->value;
    }

    public function updatedDivision(): void
    {
        $this->confirmDiscardOrLoad();
    }

    public function updatedLocation(): void
    {
        $this->confirmDiscardOrLoad();
    }

    public function loadMenu(): void
    {
        $menu = $this->resolveMenu();

        if ($menu === null) {
            $this->menuId = null;
            $this->items = [];
            $this->isDirty = false;

            return;
        }

        Gate::authorize('update', $menu);

        $this->menuId = $menu->id;

        $records = MenuItem::query()
            ->where('menu_id', $menu->id)
            ->with(['page' => fn ($query) => $query->withTrashed()->with('division')])
            ->orderBy('sort_order')
            ->get();

        $this->items = $records->map(fn (MenuItem $item): array => $this->mapItem($item))->values()->all();
        $this->isDirty = false;
        $this->showPreview = false;
        $this->editingKey = null;
    }

    public function discardChanges(): void
    {
        $this->loadMenu();

        Notification::make()
            ->title('Changes discarded')
            ->success()
            ->send();
    }

    public function addSelectedPages(): void
    {
        if ($this->menuId === null) {
            $this->notifyMissingMenu();

            return;
        }

        $pageIds = collect($this->selectedPageIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($pageIds->isEmpty()) {
            Notification::make()
                ->title('Select at least one page')
                ->warning()
                ->send();

            return;
        }

        $pages = ContentPage::query()
            ->with('division')
            ->whereIn('id', $pageIds)
            ->get()
            ->keyBy('id');

        foreach ($pageIds as $pageId) {
            $page = $pages->get($pageId);

            if ($page === null) {
                continue;
            }

            $this->items[] = $this->makeDraftItem([
                'type' => MenuItemType::Page->value,
                'page_id' => $page->id,
                'title' => null,
                'url' => null,
                'resolved_title' => $page->title,
                'warnings' => [
                    'missing_page' => false,
                    'unpublished' => $page->status !== PageStatus::Published,
                    'soft_deleted' => false,
                ],
            ]);
        }

        $this->selectedPageIds = [];
        $this->isDirty = true;
    }

    public function addCustomLink(): void
    {
        if ($this->menuId === null) {
            $this->notifyMissingMenu();

            return;
        }

        $data = $this->addLinkForm->getState();

        $this->items[] = $this->makeDraftItem([
            'type' => MenuItemType::Link->value,
            'page_id' => null,
            'title' => $data['title'],
            'url' => $data['url'],
            'resolved_title' => $data['title'],
        ]);

        $this->addLinkForm->fill(['title' => '', 'url' => '']);
        $this->isDirty = true;
    }

    public function addLabel(): void
    {
        if ($this->menuId === null) {
            $this->notifyMissingMenu();

            return;
        }

        $data = $this->addLabelForm->getState();

        $this->items[] = $this->makeDraftItem([
            'type' => MenuItemType::Label->value,
            'page_id' => null,
            'title' => $data['title'],
            'url' => null,
            'resolved_title' => $data['title'],
        ]);

        $this->addLabelForm->fill(['title' => '']);
        $this->isDirty = true;
    }

    public function toggleActive(string $key): void
    {
        foreach ($this->items as $index => $item) {
            if ($item['key'] !== $key) {
                continue;
            }

            $this->items[$index]['is_active'] = ! (bool) $item['is_active'];
            $this->isDirty = true;

            return;
        }
    }

    public function deleteItem(string $key): void
    {
        $keysToRemove = $this->collectDescendantKeys($key);
        $keysToRemove[] = $key;

        $this->items = collect($this->items)
            ->reject(fn (array $item): bool => in_array($item['key'], $keysToRemove, true))
            ->values()
            ->all();

        $this->reindexSortOrders();
        $this->isDirty = true;

        if ($this->editingKey === $key) {
            $this->editingKey = null;
        }
    }

    public function moveUp(string $key): void
    {
        $this->moveAmongSiblings($key, -1);
    }

    public function moveDown(string $key): void
    {
        $this->moveAmongSiblings($key, 1);
    }

    public function indent(string $key): void
    {
        $index = $this->indexOfKey($key);

        if ($index === null) {
            return;
        }

        $item = $this->items[$index];
        $level = $this->levelFor($item);

        if ($level >= MenuItem::MAX_DEPTH) {
            Notification::make()
                ->title('Maximum depth is 3 levels')
                ->warning()
                ->send();

            return;
        }

        $siblings = $this->siblingKeys($item['parent_key'] ?? null);
        $position = array_search($key, $siblings, true);

        if ($position === false || $position === 0) {
            Notification::make()
                ->title('Indent needs a previous sibling')
                ->warning()
                ->send();

            return;
        }

        $newParentKey = $siblings[$position - 1];
        $this->items[$index]['parent_key'] = $newParentKey;

        if ($this->levelFor($this->items[$index]) > 1) {
            $this->items[$index]['is_mega'] = false;
        }

        $this->reindexSortOrders();
        $this->isDirty = true;
    }

    public function outdent(string $key): void
    {
        $index = $this->indexOfKey($key);

        if ($index === null) {
            return;
        }

        $item = $this->items[$index];
        $parentKey = $item['parent_key'] ?? null;

        if ($parentKey === null) {
            return;
        }

        $parent = $this->itemByKey($parentKey);

        if ($parent === null) {
            return;
        }

        $this->items[$index]['parent_key'] = $parent['parent_key'] ?? null;
        $this->reindexSortOrders();
        $this->isDirty = true;
    }

    public function openEdit(string $key): void
    {
        $item = $this->itemByKey($key);

        if ($item === null) {
            return;
        }

        $this->editingKey = $key;
        $this->editForm->fill([
            'title' => $item['title'],
            'icon' => $item['icon'],
            'badge' => $item['badge'],
            'target_blank' => ($item['target'] ?? '_self') === '_blank',
            'is_mega' => (bool) ($item['is_mega'] ?? false),
            'show_from_price_badge' => (bool) ($item['show_from_price_badge'] ?? false),
        ]);
    }

    public function saveEdit(): void
    {
        if ($this->editingKey === null) {
            return;
        }

        $index = $this->indexOfKey($this->editingKey);

        if ($index === null) {
            return;
        }

        $data = $this->editForm->getState();
        $level = $this->levelFor($this->items[$index]);

        $this->items[$index]['title'] = filled($data['title'] ?? null) ? $data['title'] : null;
        $this->items[$index]['icon'] = filled($data['icon'] ?? null) ? $data['icon'] : null;
        $this->items[$index]['badge'] = filled($data['badge'] ?? null) ? $data['badge'] : null;
        $this->items[$index]['target'] = ($data['target_blank'] ?? false) ? '_blank' : '_self';
        $this->items[$index]['is_mega'] = $level === 1 && (bool) ($data['is_mega'] ?? false);
        $this->items[$index]['show_from_price_badge'] = ($this->items[$index]['type'] ?? null) === MenuItemType::Page->value
            && (bool) ($data['show_from_price_badge'] ?? false);
        $this->items[$index]['resolved_title'] = $this->resolveDraftTitle($this->items[$index]);

        $this->editingKey = null;
        $this->isDirty = true;
    }

    public function closeEdit(): void
    {
        $this->editingKey = null;
    }

    /**
     * @param  list<array{key: string, parent_key: ?string}>  $order
     */
    public function reorderFromSortable(array $order): void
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

        foreach ($this->items as $index => $item) {
            if ($this->levelFor($item) > 1) {
                $this->items[$index]['is_mega'] = false;
            }

            if ($this->levelFor($item) > MenuItem::MAX_DEPTH) {
                Notification::make()
                    ->title('Maximum depth is 3 levels')
                    ->danger()
                    ->send();

                $this->loadMenu();

                return;
            }
        }

        $this->isDirty = true;
    }

    public function save(): void
    {
        if ($this->menuId === null) {
            $this->notifyMissingMenu();

            return;
        }

        $menu = Menu::query()->findOrFail($this->menuId);
        Gate::authorize('update', $menu);

        $errors = $this->validateTree();

        if ($errors !== []) {
            Notification::make()
                ->title('Cannot save menu')
                ->body(implode(' ', $errors))
                ->danger()
                ->send();

            return;
        }

        DB::transaction(function () use ($menu): void {
            $existingIds = MenuItem::query()->where('menu_id', $menu->id)->pluck('id')->all();
            $keptIds = [];
            $keyToId = [];

            $ordered = $this->orderedItems();

            foreach ($ordered as $item) {
                $payload = $this->persistPayload($item, $menu->id, null);

                if (! empty($item['id'])) {
                    $record = MenuItem::query()->where('menu_id', $menu->id)->whereKey($item['id'])->first();

                    if ($record) {
                        $record->update($payload);
                        $keptIds[] = $record->id;
                        $keyToId[$item['key']] = $record->id;

                        continue;
                    }
                }

                $record = MenuItem::query()->create($payload);
                $keptIds[] = $record->id;
                $keyToId[$item['key']] = $record->id;
            }

            foreach ($ordered as $item) {
                $parentKey = $item['parent_key'] ?? null;
                $parentId = $parentKey ? ($keyToId[$parentKey] ?? null) : null;
                $id = $keyToId[$item['key']] ?? null;

                if ($id === null) {
                    continue;
                }

                MenuItem::query()->whereKey($id)->update([
                    'parent_id' => $parentId,
                    'sort_order' => $item['sort_order'],
                ]);
            }

            $toDelete = array_diff($existingIds, $keptIds);

            if ($toDelete !== []) {
                MenuItem::query()->whereIn('id', $toDelete)->delete();
            }
        });

        app(MenuService::class)->forgetAll();
        $this->loadMenu();

        Notification::make()
            ->title('Menu saved')
            ->success()
            ->send();
    }

    /**
     * @return list<array{key: string, title: ?string, type: string, children: list<array>}>
     */
    public function previewTree(): array
    {
        return $this->buildPreviewNodes(null);
    }

    /**
     * @return list<array{id: int, title: string, division: ?string, is_foreign: bool, status: string}>
     */
    public function searchablePages(): array
    {
        $menuDivisionId = $this->resolvedDivisionId();

        $query = ContentPage::query()
            ->with('division')
            ->orderBy('title');

        if (filled($this->pageSearch)) {
            $term = '%'.$this->pageSearch.'%';
            $query->where(function ($builder) use ($term): void {
                $builder->where('title', 'like', $term)
                    ->orWhere('slug', 'like', $term);
            });
        }

        return $query
            ->limit(40)
            ->get()
            ->map(function (ContentPage $page) use ($menuDivisionId): array {
                return [
                    'id' => $page->id,
                    'title' => $page->title,
                    'division' => $page->division?->name,
                    'is_foreign' => $menuDivisionId !== null && $page->division_id !== $menuDivisionId,
                    'status' => $page->status?->value ?? 'draft',
                ];
            })
            ->all();
    }

    /**
     * @return array{value: string|int, label: string}[]
     */
    public function divisionOptions(): array
    {
        $options = [
            ['value' => 'shared', 'label' => 'Shared'],
        ];

        foreach (Division::query()->orderBy('sort_order')->get() as $division) {
            $options[] = [
                'value' => $division->id,
                'label' => $division->name,
            ];
        }

        return $options;
    }

    /**
     * @return array{value: string, label: string}[]
     */
    public function locationOptions(): array
    {
        return collect(MenuLocation::cases())
            ->map(fn (MenuLocation $location): array => [
                'value' => $location->value,
                'label' => match ($location) {
                    MenuLocation::Main => 'Main header (this division only)',
                    MenuLocation::Footer => 'Footer (this division only)',
                    default => $location->name,
                },
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function nestedItems(?string $parentKey = null): array
    {
        return collect($this->items)
            ->filter(fn (array $item): bool => ($item['parent_key'] ?? null) === $parentKey)
            ->sortBy('sort_order')
            ->values()
            ->map(function (array $item): array {
                $item['children'] = $this->nestedItems($item['key']);
                $item['level'] = $this->levelFor($item);
                $item['has_warnings'] = (bool) (
                    ($item['warnings']['missing_page'] ?? false)
                    || ($item['warnings']['unpublished'] ?? false)
                    || ($item['warnings']['soft_deleted'] ?? false)
                );

                return $item;
            })
            ->all();
    }

    private function confirmDiscardOrLoad(): void
    {
        $this->loadMenu();
    }

    private function resolveMenu(): ?Menu
    {
        $query = Menu::query()->where('location', $this->location);

        if ($this->division === 'shared' || $this->division === null || $this->division === '') {
            $query->whereNull('division_id');
        } else {
            $query->where('division_id', (int) $this->division);
        }

        return $query->first();
    }

    private function resolvedDivisionId(): ?int
    {
        if ($this->division === 'shared' || $this->division === null || $this->division === '') {
            return null;
        }

        return (int) $this->division;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function makeDraftItem(array $overrides): array
    {
        $sort = collect($this->items)
            ->filter(fn (array $item): bool => ($item['parent_key'] ?? null) === null)
            ->max('sort_order');

        return array_merge([
            'key' => 'new-'.Str::uuid()->toString(),
            'id' => null,
            'parent_key' => null,
            'type' => MenuItemType::Label->value,
            'page_id' => null,
            'title' => null,
            'url' => null,
            'icon' => null,
            'badge' => null,
            'target' => '_self',
            'is_mega' => false,
            'show_from_price_badge' => false,
            'is_active' => true,
            'sort_order' => is_numeric($sort) ? ((int) $sort + 1) : 0,
            'resolved_title' => null,
            'warnings' => [
                'missing_page' => false,
                'unpublished' => false,
                'soft_deleted' => false,
            ],
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function mapItem(MenuItem $item): array
    {
        $parentKey = $item->parent_id ? (string) $item->parent_id : null;

        return [
            'key' => (string) $item->id,
            'id' => $item->id,
            'parent_key' => $parentKey,
            // Dual-read until Slice 2: Menu Builder still edits label + is_mega.
            'type' => $item->legacyTypeValue(),
            'page_id' => $item->page_id,
            'title' => $item->title,
            'url' => $item->url,
            'icon' => $item->icon,
            'badge' => $item->badge,
            'target' => $item->target ?: '_self',
            'is_mega' => $item->isMegaItem(),
            'show_from_price_badge' => $item->showPrice(),
            'is_active' => (bool) $item->is_active,
            'sort_order' => (int) $item->sort_order,
            'resolved_title' => $item->resolvedTitle(),
            'warnings' => $item->warningFlags(),
        ];
    }

    /**
     * @return list<string>
     */
    private function collectDescendantKeys(string $key): array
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

    private function moveAmongSiblings(string $key, int $direction): void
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
    private function siblingKeys(?string $parentKey): array
    {
        return collect($this->items)
            ->filter(fn (array $item): bool => ($item['parent_key'] ?? null) === $parentKey)
            ->sortBy('sort_order')
            ->pluck('key')
            ->values()
            ->all();
    }

    private function indexOfKey(string $key): ?int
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
    private function itemByKey(string $key): ?array
    {
        $index = $this->indexOfKey($key);

        return $index === null ? null : $this->items[$index];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function levelFor(array $item): int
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

    private function editingLevel(): int
    {
        if ($this->editingKey === null) {
            return 1;
        }

        $item = $this->itemByKey($this->editingKey);

        return $item ? $this->levelFor($item) : 1;
    }

    private function reindexSortOrders(): void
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

    /**
     * @return list<string>
     */
    private function validateTree(): array
    {
        $errors = [];

        foreach ($this->items as $item) {
            $level = $this->levelFor($item);

            if ($level > MenuItem::MAX_DEPTH) {
                $errors[] = 'Menu items cannot nest deeper than 3 levels.';
            }

            if ($item['type'] === MenuItemType::Link->value && blank($item['url'] ?? null)) {
                $errors[] = 'Custom links require a URL.';
            }

            if ($item['type'] === MenuItemType::Page->value && blank($item['page_id'] ?? null)) {
                $errors[] = 'Page items require a page.';
            }

            if ($item['type'] === MenuItemType::Label->value && (filled($item['url'] ?? null) || filled($item['page_id'] ?? null))) {
                $errors[] = 'Labels cannot have a URL or page.';
            }

            if (($item['is_mega'] ?? false) && $level !== 1) {
                $errors[] = 'Mega menu can only be set on top-level items.';
            }

            if ($item['is_mega'] ?? false) {
                $childCount = collect($this->items)
                    ->filter(fn (array $child): bool => ($child['parent_key'] ?? null) === $item['key'])
                    ->count();

                if ($childCount < 1) {
                    $errors[] = 'Mega menu items must have at least one child.';
                }
            }
        }

        return array_values(array_unique($errors));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function orderedItems(): array
    {
        $result = [];
        $walk = function (?string $parentKey) use (&$walk, &$result): void {
            $children = collect($this->items)
                ->filter(fn (array $item): bool => ($item['parent_key'] ?? null) === $parentKey)
                ->sortBy('sort_order')
                ->values();

            foreach ($children as $position => $item) {
                $item['sort_order'] = $position;
                $result[] = $item;
                $walk($item['key']);
            }
        };

        $walk(null);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function persistPayload(array $item, int $menuId, ?int $parentId): array
    {
        $type = MenuItemType::from($item['type']);
        $isMega = (bool) ($item['is_mega'] ?? false);

        // Dual-read write path: keep storing navbar v2 types when possible.
        if ($type === MenuItemType::Label && $isMega) {
            $type = MenuItemType::Mega;
        } elseif ($type === MenuItemType::Label && $parentId !== null) {
            $parentType = MenuItem::query()->whereKey($parentId)->value('type');
            if (in_array($parentType, [MenuItemType::Mega->value, 'mega'], true)) {
                $type = MenuItemType::Group;
            }
        }

        $pageId = $type === MenuItemType::Page ? ($item['page_id'] ?? null) : null;
        $url = $type === MenuItemType::Link ? ($item['url'] ?? null) : null;
        $title = $item['title'] ?? null;

        if ($type->isStructural()) {
            $pageId = null;
            $url = null;
        }

        return [
            'menu_id' => $menuId,
            'parent_id' => $parentId,
            'type' => $type->value,
            'page_id' => $pageId,
            'title' => $title,
            'url' => $url,
            'icon' => $item['icon'] ?? null,
            'badge' => $item['badge'] ?? null,
            'target' => $item['target'] ?? '_self',
            'is_mega' => $type === MenuItemType::Mega || $isMega,
            'show_from_price_badge' => (bool) ($item['show_from_price_badge'] ?? false),
            'is_active' => (bool) ($item['is_active'] ?? true),
            'sort_order' => (int) ($item['sort_order'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function resolveDraftTitle(array $item): ?string
    {
        if (filled($item['title'] ?? null)) {
            return $item['title'];
        }

        if (($item['type'] ?? null) === MenuItemType::Page->value && ! empty($item['page_id'])) {
            return ContentPage::withTrashed()->find($item['page_id'])?->title;
        }

        return $item['resolved_title'] ?? null;
    }

    /**
     * @return list<array{key: string, title: ?string, type: string, children: list<array>}>
     */
    private function buildPreviewNodes(?string $parentKey): array
    {
        return collect($this->nestedItems($parentKey))
            ->filter(fn (array $item): bool => (bool) $item['is_active'])
            ->map(fn (array $item): array => [
                'key' => $item['key'],
                'title' => $item['resolved_title'],
                'type' => $item['type'],
                'children' => collect($item['children'] ?? [])
                    ->filter(fn (array $child): bool => (bool) $child['is_active'])
                    ->map(fn (array $child): array => [
                        'key' => $child['key'],
                        'title' => $child['resolved_title'],
                        'type' => $child['type'],
                        'children' => collect($child['children'] ?? [])
                            ->filter(fn (array $grand): bool => (bool) $grand['is_active'])
                            ->map(fn (array $grand): array => [
                                'key' => $grand['key'],
                                'title' => $grand['resolved_title'],
                                'type' => $grand['type'],
                                'children' => [],
                            ])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    private function notifyMissingMenu(): void
    {
        Notification::make()
            ->title('No menu found for this division and location')
            ->body('Menus are created by the seeder. Run database seeding first.')
            ->danger()
            ->send();
    }
}
