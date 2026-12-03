<?php

namespace App\Filament\Pages;

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Enums\PageStatus;
use App\Filament\Pages\Concerns\HandlesNestedTree;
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
 * @property Form $addMegaForm
 * @property Form $addGroupForm
 * @property Form $editForm
 */
class MenuBuilder extends FilamentPage implements HasForms
{
    use HandlesNestedTree;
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

    public bool $showAllDivisionPages = false;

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
    public array $addMegaData = [];

    /**
     * @var array<string, mixed>
     */
    public array $addGroupData = [];

    /**
     * @var list<string>
     */
    public array $collapsedKeys = [];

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
        $this->addMegaForm->fill([
            'title' => '',
            'url' => '',
        ]);
        $this->addGroupForm->fill([
            'title' => '',
            'url' => '',
        ]);
        $this->editForm->fill([]);

        $this->loadMenu();
    }

    protected function getForms(): array
    {
        return [
            'addLinkForm',
            'addLabelForm',
            'addMegaForm',
            'addGroupForm',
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

    public function addMegaForm(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Mega menu title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('url')
                    ->label('Optional link URL')
                    ->maxLength(2048)
                    ->helperText('Optional path or URL when the mega title should link somewhere.'),
            ])
            ->statePath('addMegaData');
    }

    public function addGroupForm(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Group title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('url')
                    ->label('Optional link URL')
                    ->maxLength(2048)
                    ->helperText('Optional hub page link for this group heading.'),
            ])
            ->statePath('addGroupData');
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
                Forms\Components\Select::make('item_type')
                    ->label('Item type')
                    ->options(collect(MenuItemType::cases())->mapWithKeys(
                        fn (MenuItemType $type): array => [$type->value => ucfirst($type->value)]
                    )->all())
                    ->required()
                    ->disabled(fn (): bool => $this->editingItemIsPage())
                    ->helperText(fn (): string => $this->editingItemIsPage()
                        ? 'Page items stay type Page.'
                        : 'Mega only at top level; group only under mega.'),
                Forms\Components\Toggle::make('show_from_price_badge')
                    ->label('Show from-price badge')
                    ->helperText('Read-only badge from the page’s pricing plan (computed, not stored as a price).')
                    ->visible(fn (): bool => $this->editingItemIsPage()),
                Forms\Components\TextInput::make('link_url')
                    ->label('Optional link URL')
                    ->maxLength(2048)
                    ->visible(fn (): bool => $this->editingStructuralWithLink()),
                Forms\Components\Select::make('link_page_id')
                    ->label('Optional linked page')
                    ->searchable()
                    ->native(false)
                    ->options(fn (): array => ContentPage::query()
                        ->when($this->resolvedDivisionId(), fn ($q, $id) => $q->where('division_id', $id))
                        ->orderBy('title')
                        ->limit(200)
                        ->pluck('title', 'id')
                        ->all())
                    ->visible(fn (): bool => $this->editingStructuralWithLink()),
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

    private function editingStructuralWithLink(): bool
    {
        if ($this->editingKey === null) {
            return false;
        }

        $item = $this->itemByKey($this->editingKey);
        $type = MenuItemType::tryFrom((string) ($item['type'] ?? ''));

        return in_array($type, [MenuItemType::Mega, MenuItemType::Group], true);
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

        $unpublishedCount = $pages->filter(
            fn (ContentPage $page): bool => $page->status !== PageStatus::Published
        )->count();

        if ($unpublishedCount > 0) {
            Notification::make()
                ->title($unpublishedCount.' unpublished page'.($unpublishedCount === 1 ? '' : 's').' added')
                ->body('Unpublished pages are hidden on the live site until you publish them.')
                ->warning()
                ->send();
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

    public function addMega(): void
    {
        if ($this->menuId === null) {
            $this->notifyMissingMenu();

            return;
        }

        $data = $this->addMegaForm->getState();

        $this->items[] = $this->makeDraftItem([
            'type' => MenuItemType::Mega->value,
            'page_id' => null,
            'title' => $data['title'],
            'url' => filled($data['url'] ?? null) ? $data['url'] : null,
            'resolved_title' => $data['title'],
        ]);

        $this->addMegaForm->fill(['title' => '', 'url' => '']);
        $this->isDirty = true;
    }

    public function addGroup(): void
    {
        if ($this->menuId === null) {
            $this->notifyMissingMenu();

            return;
        }

        $data = $this->addGroupForm->getState();

        $this->items[] = $this->makeDraftItem([
            'type' => MenuItemType::Group->value,
            'page_id' => null,
            'title' => $data['title'],
            'url' => filled($data['url'] ?? null) ? $data['url'] : null,
            'resolved_title' => $data['title'],
        ]);

        $this->addGroupForm->fill(['title' => '', 'url' => '']);
        $this->isDirty = true;
    }

    public function toggleCollapsed(string $key): void
    {
        if (in_array($key, $this->collapsedKeys, true)) {
            $this->collapsedKeys = array_values(array_diff($this->collapsedKeys, [$key]));
        } else {
            $this->collapsedKeys[] = $key;
        }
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
            'item_type' => $item['type'] ?? MenuItemType::Label->value,
            'show_from_price_badge' => (bool) ($item['show_from_price_badge'] ?? false),
            'link_url' => $item['url'] ?? null,
            'link_page_id' => $item['page_id'] ?? null,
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

        $this->items[$index]['title'] = filled($data['title'] ?? null) ? $data['title'] : null;
        $this->items[$index]['icon'] = filled($data['icon'] ?? null) ? $data['icon'] : null;
        $this->items[$index]['badge'] = filled($data['badge'] ?? null) ? $data['badge'] : null;
        $this->items[$index]['target'] = ($data['target_blank'] ?? false) ? '_blank' : '_self';

        if (($this->items[$index]['type'] ?? null) !== MenuItemType::Page->value) {
            $chosen = MenuItemType::tryFrom((string) ($data['item_type'] ?? '')) ?? MenuItemType::Label;
            $this->items[$index]['type'] = $chosen->value;

            if ($chosen === MenuItemType::Page) {
                $this->items[$index]['type'] = MenuItemType::Label->value;
            }
        }

        $this->items[$index]['show_from_price_badge'] = ($this->items[$index]['type'] ?? null) === MenuItemType::Page->value
            && (bool) ($data['show_from_price_badge'] ?? false);

        if ($this->editingStructuralWithLink()) {
            $this->items[$index]['url'] = filled($data['link_url'] ?? null) ? $data['link_url'] : null;
            $this->items[$index]['page_id'] = filled($data['link_page_id'] ?? null) ? (int) $data['link_page_id'] : null;
        }

        $this->items[$index]['resolved_title'] = $this->resolveDraftTitle($this->items[$index]);

        $this->editingKey = null;
        $this->isDirty = true;
    }

    public function closeEdit(): void
    {
        $this->editingKey = null;
    }

    protected function abortSortableReorderIfInvalid(): bool
    {
        foreach ($this->items as $item) {
            if ($this->levelFor($item) > MenuItem::MAX_DEPTH) {
                Notification::make()
                    ->title('Maximum depth is 3 levels')
                    ->danger()
                    ->send();

                $this->loadMenu();

                return true;
            }
        }

        return false;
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

        if (! $this->showAllDivisionPages && $menuDivisionId !== null) {
            $query->where('division_id', $menuDivisionId);
        }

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
                    MenuLocation::Topbar => 'Top strip',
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
            'type' => $item->type->value,
            'page_id' => $item->page_id,
            'title' => $item->title,
            'url' => $item->url,
            'icon' => $item->icon,
            'badge' => $item->badge,
            'target' => $item->target ?: '_self',
            'show_from_price_badge' => $item->showPrice(),
            'is_active' => (bool) $item->is_active,
            'sort_order' => (int) $item->sort_order,
            'resolved_title' => $item->resolvedTitle(),
            'warnings' => $item->warningFlags(),
        ];
    }

    private function editingLevel(): int
    {
        if ($this->editingKey === null) {
            return 1;
        }

        $item = $this->itemByKey($this->editingKey);

        return $item ? $this->levelFor($item) : 1;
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

            $type = MenuItemType::tryFrom((string) ($item['type'] ?? '')) ?? MenuItemType::Label;

            if ($type === MenuItemType::Label && (filled($item['url'] ?? null) || filled($item['page_id'] ?? null))) {
                $errors[] = 'Labels cannot have a URL or page.';
            }

            if ($type === MenuItemType::Mega && $level !== 1) {
                $errors[] = 'Mega menu can only be set on top-level items.';
            }

            if ($type === MenuItemType::Mega) {
                $children = collect($this->items)
                    ->filter(fn (array $child): bool => ($child['parent_key'] ?? null) === $item['key']);

                $leafCount = $children->filter(function (array $child): bool {
                    $childType = MenuItemType::tryFrom((string) ($child['type'] ?? '')) ?? MenuItemType::Label;

                    return in_array($childType, [MenuItemType::Group, MenuItemType::Link, MenuItemType::Page], true);
                })->count();

                if ($leafCount < 1) {
                    $errors[] = 'Mega menu items must have at least one group or link child.';
                }
            }

            if ($type === MenuItemType::Group) {
                $parentKey = $item['parent_key'] ?? null;

                if ($parentKey !== null) {
                    $parent = $this->itemByKey($parentKey);
                    $parentType = MenuItemType::tryFrom((string) ($parent['type'] ?? '')) ?? MenuItemType::Label;

                    if ($parentType !== MenuItemType::Mega) {
                        $errors[] = 'Nested group items must be under a mega item.';
                    }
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

        $title = $item['title'] ?? null;

        $pageId = match ($type) {
            MenuItemType::Page => $item['page_id'] ?? null,
            MenuItemType::Mega, MenuItemType::Group => $item['page_id'] ?? null,
            default => null,
        };

        $url = match ($type) {
            MenuItemType::Link => $item['url'] ?? null,
            MenuItemType::Mega, MenuItemType::Group => filled($item['url'] ?? null) ? $item['url'] : null,
            default => null,
        };

        if ($type === MenuItemType::Label) {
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
