<?php

namespace App\Filament\Pages;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingButtonMode;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingNodeType;
use App\Filament\Resources\PricingPlanResource;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Services\DivisionContext;
use App\Services\PricingService;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page as FilamentPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * @property Form $renameGroupForm
 */
class PricingBuilder extends FilamentPage implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'Library';

    protected static ?string $navigationLabel = 'Pricing builder';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.pricing-builder';

    protected static ?string $title = 'Pricing builder';

    #[Url]
    public string|int|null $division = null;

    /**
     * @var list<array<string, mixed>>
     */
    public array $items = [];

    /**
     * @var list<int|string>
     */
    public array $selectedPlanIds = [];

    public string $planSearch = '';

    public bool $isDirty = false;

    public ?string $editingGroupKey = null;

    /**
     * @var array<string, mixed>
     */
    public array $renameGroupData = [];

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', PricingPlan::class);
    }

    public function mount(): void
    {
        if ($this->division === null) {
            $current = app(DivisionContext::class)->current();
            $this->division = is_int($current) ? $current : (Division::image()?->id ?? Division::query()->value('id'));
        }

        $this->renameGroupForm->fill(['title' => '']);
        $this->loadTree();
    }

    /**
     * @return array<int, Actions\Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('createPlan')
                ->label('Create pricing plan')
                ->icon('heroicon-o-plus')
                ->form([
                    Forms\Components\TextInput::make('title')
                        ->label('Plan / page title')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Creates a service page and a pricing plan linked to it.'),
                    Forms\Components\Select::make('display_style')
                        ->label('Display style')
                        ->options(collect(PricingDisplayStyle::cases())->mapWithKeys(
                            fn (PricingDisplayStyle $style): array => [$style->value => $style->getLabel()]
                        )->all())
                        ->required()
                        ->default(fn (): string => $this->defaultDisplayStyle()->value)
                        ->helperText('List = Image item rows. Tiers = Video Basic/Medium/Advanced.'),
                ])
                ->action(function (array $data): void {
                    $this->createPlanWithPage(
                        title: (string) $data['title'],
                        displayStyle: PricingDisplayStyle::tryFrom((string) $data['display_style']) ?? $this->defaultDisplayStyle(),
                    );
                }),
        ];
    }

    public function createPlanWithPage(string $title, ?PricingDisplayStyle $displayStyle = null): void
    {
        $divisionId = $this->resolvedDivisionId();

        if ($divisionId === null) {
            Notification::make()
                ->title('Select a division first')
                ->warning()
                ->send();

            return;
        }

        Gate::authorize('create', PricingPlan::class);

        $title = trim($title);

        if ($title === '') {
            Notification::make()
                ->title('Title is required')
                ->danger()
                ->send();

            return;
        }

        $displayStyle ??= $this->defaultDisplayStyle();
        $baseSlug = Str::slug($title) ?: 'pricing-plan';
        $slug = $baseSlug;
        $suffix = 2;

        while (Page::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        $page = Page::query()->create([
            'division_id' => $divisionId,
            'title' => $title,
            'slug' => $slug,
            'template' => PageTemplate::Service,
            'is_home' => false,
            'blocks' => [],
            'status' => PageStatus::Draft,
            'show_in_menu' => false,
            'sort_order' => 0,
        ]);

        $plan = PricingPlan::query()->create([
            'page_id' => $page->id,
            'division_id' => $divisionId,
            'title_override' => $title,
            'display_style' => $displayStyle,
            'button_mode' => PricingButtonMode::FreeTrialAndQuote,
            'is_active' => true,
        ]);

        $this->addPlanForPage((int) $page->id);
        $this->save();

        Notification::make()
            ->title('Pricing plan created')
            ->body('Draft page “'.$title.'” is in the tree. Add prices on the next screen.')
            ->success()
            ->send();

        $this->redirect(PricingPlanResource::getUrl('edit', ['record' => $plan]));
    }

    private function defaultDisplayStyle(): PricingDisplayStyle
    {
        $division = Division::query()->find($this->resolvedDivisionId());

        return $division?->isVideo()
            ? PricingDisplayStyle::Tiers
            : PricingDisplayStyle::List;
    }

    protected function getForms(): array
    {
        return [
            'renameGroupForm',
        ];
    }

    public function renameGroupForm(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Group title')
                    ->required()
                    ->maxLength(255),
            ])
            ->statePath('renameGroupData');
    }

    public function updatedDivision(): void
    {
        $this->loadTree();
    }

    public function loadTree(): void
    {
        $divisionId = $this->resolvedDivisionId();

        if ($divisionId === null) {
            $this->items = [];
            $this->isDirty = false;

            return;
        }

        $usageCounts = PricingNode::query()
            ->whereNotNull('plan_id')
            ->selectRaw('plan_id, count(*) as usage_count')
            ->groupBy('plan_id')
            ->pluck('usage_count', 'plan_id');

        $records = PricingNode::query()
            ->where('division_id', $divisionId)
            ->with(['plan.page', 'plan.items'])
            ->orderBy('sort_order')
            ->get();

        $this->items = $records
            ->map(fn (PricingNode $node): array => $this->mapNode($node, $usageCounts))
            ->values()
            ->all();

        $this->isDirty = false;
        $this->editingGroupKey = null;
    }

    public function discardChanges(): void
    {
        $this->loadTree();

        Notification::make()
            ->title('Changes discarded')
            ->success()
            ->send();
    }

    public function addGroup(): void
    {
        $divisionId = $this->resolvedDivisionId();

        if ($divisionId === null) {
            return;
        }

        $this->items[] = $this->makeDraftItem([
            'type' => PricingNodeType::Group->value,
            'plan_id' => null,
            'title' => 'New group',
            'resolved_title' => 'New group',
        ]);

        $this->isDirty = true;
    }

    public function addPlanForPage(int $pageId): void
    {
        $divisionId = $this->resolvedDivisionId();

        if ($divisionId === null) {
            return;
        }

        $page = Page::query()->find($pageId);

        if ($page === null) {
            return;
        }

        $plan = PricingPlan::query()->where('page_id', $pageId)->first();

        if ($plan === null) {
            Gate::authorize('create', PricingPlan::class);

            $plan = PricingPlan::query()->create([
                'page_id' => $pageId,
                'division_id' => $page->division_id,
            ]);
        }

        if ($this->planAlreadyInTree((int) $plan->id)) {
            Notification::make()
                ->title('Plan already in this tree')
                ->warning()
                ->send();

            return;
        }

        $usageCounts = PricingNode::query()
            ->where('plan_id', $plan->id)
            ->selectRaw('plan_id, count(*) as usage_count')
            ->groupBy('plan_id')
            ->pluck('usage_count', 'plan_id');

        $this->items[] = $this->makeDraftItem(
            $this->planDraftPayload($plan, $usageCounts),
        );

        $this->isDirty = true;
    }

    public function addSelectedPlans(): void
    {
        $divisionId = $this->resolvedDivisionId();

        if ($divisionId === null) {
            return;
        }

        $planIds = collect($this->selectedPlanIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($planIds->isEmpty()) {
            Notification::make()
                ->title('Select at least one plan')
                ->warning()
                ->send();

            return;
        }

        $plans = PricingPlan::query()
            ->with(['page.division', 'items'])
            ->whereIn('id', $planIds)
            ->get()
            ->keyBy('id');

        $usageCounts = PricingNode::query()
            ->whereIn('plan_id', $planIds)
            ->selectRaw('plan_id, count(*) as usage_count')
            ->groupBy('plan_id')
            ->pluck('usage_count', 'plan_id');

        foreach ($planIds as $planId) {
            $plan = $plans->get($planId);

            if ($plan === null || $this->planAlreadyInTree($planId)) {
                continue;
            }

            $this->items[] = $this->makeDraftItem(
                $this->planDraftPayload($plan, $usageCounts),
            );
        }

        $this->selectedPlanIds = [];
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

    public function removeFromTree(string $key): void
    {
        $keysToRemove = $this->collectDescendantKeys($key);
        $keysToRemove[] = $key;

        $this->items = collect($this->items)
            ->reject(fn (array $item): bool => in_array($item['key'], $keysToRemove, true))
            ->values()
            ->all();

        $this->reindexSortOrders();
        $this->isDirty = true;

        if ($this->editingGroupKey === $key) {
            $this->editingGroupKey = null;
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

        if ($level >= PricingNode::MAX_DEPTH) {
            Notification::make()
                ->title('Maximum depth is 2 levels')
                ->warning()
                ->send();

            return;
        }

        if (($item['type'] ?? null) === PricingNodeType::Group->value) {
            Notification::make()
                ->title('Groups must stay at the top level')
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
        $parent = $this->itemByKey($newParentKey);

        if ($parent === null || ($parent['type'] ?? null) !== PricingNodeType::Group->value) {
            Notification::make()
                ->title('Plans can only nest under a group')
                ->warning()
                ->send();

            return;
        }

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

    public function openRenameGroup(string $key): void
    {
        $item = $this->itemByKey($key);

        if ($item === null || ($item['type'] ?? null) !== PricingNodeType::Group->value) {
            return;
        }

        $this->editingGroupKey = $key;
        $this->renameGroupForm->fill([
            'title' => $item['title'] ?? $item['resolved_title'],
        ]);
    }

    public function saveRenameGroup(): void
    {
        if ($this->editingGroupKey === null) {
            return;
        }

        $index = $this->indexOfKey($this->editingGroupKey);

        if ($index === null) {
            return;
        }

        $data = $this->renameGroupForm->getState();
        $title = trim((string) ($data['title'] ?? ''));

        $this->items[$index]['title'] = $title;
        $this->items[$index]['resolved_title'] = $title !== '' ? $title : 'New group';
        $this->editingGroupKey = null;
        $this->isDirty = true;
    }

    public function closeRenameGroup(): void
    {
        $this->editingGroupKey = null;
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

        foreach ($this->items as $item) {
            if ($this->levelFor($item) > PricingNode::MAX_DEPTH) {
                Notification::make()
                    ->title('Maximum depth is 2 levels')
                    ->danger()
                    ->send();

                $this->loadTree();

                return;
            }

            $parentKey = $item['parent_key'] ?? null;

            if ($parentKey !== null) {
                $parent = $this->itemByKey($parentKey);

                if (($item['type'] ?? null) === PricingNodeType::Plan->value
                    && ($parent['type'] ?? null) !== PricingNodeType::Group->value) {
                    Notification::make()
                        ->title('Plans can only nest under a group')
                        ->danger()
                        ->send();

                    $this->loadTree();

                    return;
                }
            }
        }

        $this->isDirty = true;
    }

    public function save(): void
    {
        $divisionId = $this->resolvedDivisionId();

        if ($divisionId === null) {
            return;
        }

        Gate::authorize('viewAny', PricingPlan::class);

        $errors = $this->validateTree();

        if ($errors !== []) {
            Notification::make()
                ->title('Cannot save pricing tree')
                ->body(implode(' ', $errors))
                ->danger()
                ->send();

            return;
        }

        DB::transaction(function () use ($divisionId): void {
            $existingIds = PricingNode::query()
                ->where('division_id', $divisionId)
                ->pluck('id')
                ->all();
            $keptIds = [];
            $keyToId = [];

            $ordered = $this->orderedItems();

            foreach ($ordered as $item) {
                $payload = $this->persistPayload($item, $divisionId, null);

                if (! empty($item['id'])) {
                    $record = PricingNode::query()
                        ->where('division_id', $divisionId)
                        ->whereKey($item['id'])
                        ->first();

                    if ($record) {
                        $record->update($payload);
                        $keptIds[] = $record->id;
                        $keyToId[$item['key']] = $record->id;

                        continue;
                    }
                }

                $record = PricingNode::query()->create($payload);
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

                PricingNode::query()->whereKey($id)->update([
                    'parent_id' => $parentId,
                    'sort_order' => $item['sort_order'],
                ]);
            }

            $toDelete = array_diff($existingIds, $keptIds);

            if ($toDelete !== []) {
                PricingNode::query()->whereIn('id', $toDelete)->delete();
            }
        });

        app(PricingService::class)->forget($divisionId);
        $this->loadTree();

        Notification::make()
            ->title('Pricing tree saved')
            ->success()
            ->send();
    }

    public function planEditUrl(int $planId): string
    {
        return PricingPlanResource::getUrl('edit', ['record' => $planId]);
    }

    /**
     * @return array{value: int, label: string}[]
     */
    public function divisionOptions(): array
    {
        $options = [];

        foreach (Division::query()->orderBy('sort_order')->get() as $division) {
            $options[] = [
                'value' => $division->id,
                'label' => $division->name,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: int, title: string, status: string}>
     */
    public function pagesWithoutPlan(): array
    {
        $divisionId = $this->resolvedDivisionId();

        if ($divisionId === null) {
            return [];
        }

        $pagesWithPlans = PricingPlan::query()->pluck('page_id');

        return Page::query()
            ->where('division_id', $divisionId)
            ->whereNotIn('id', $pagesWithPlans)
            ->orderBy('title')
            ->limit(60)
            ->get()
            ->map(fn (Page $page): array => [
                'id' => $page->id,
                'title' => $page->title,
                'status' => $page->status?->value ?? 'draft',
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, title: string, division: ?string, from: ?string, items_count: int}>
     */
    public function searchableForeignPlans(): array
    {
        $divisionId = $this->resolvedDivisionId();

        if ($divisionId === null) {
            return [];
        }

        $query = PricingPlan::query()
            ->with(['page.division', 'items'])
            ->where(function ($builder) use ($divisionId): void {
                $builder
                    ->where('division_id', '!=', $divisionId)
                    ->orWhereNull('division_id')
                    ->orWhereHas('page', fn ($page) => $page->where('division_id', '!=', $divisionId));
            })
            ->orderBy('id');

        if (filled($this->planSearch)) {
            $term = '%'.$this->planSearch.'%';
            $query->where(function ($builder) use ($term): void {
                $builder
                    ->where('title_override', 'like', $term)
                    ->orWhereHas('page', fn ($page) => $page->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            });
        }

        return $query
            ->limit(40)
            ->get()
            ->map(function (PricingPlan $plan): array {
                return [
                    'id' => $plan->id,
                    'title' => $plan->title(),
                    'division' => $plan->page?->division?->name ?? $plan->division?->name,
                    'from' => $plan->startsFrom(),
                    'items_count' => $plan->relationLoaded('items') ? $plan->items->count() : $plan->items()->count(),
                ];
            })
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

                return $item;
            })
            ->all();
    }

    private function resolvedDivisionId(): ?int
    {
        if ($this->division === null || $this->division === '') {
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
            'type' => PricingNodeType::Plan->value,
            'plan_id' => null,
            'title' => null,
            'is_active' => true,
            'sort_order' => is_numeric($sort) ? ((int) $sort + 1) : 0,
            'resolved_title' => null,
            'starts_from' => null,
            'items_count' => 0,
            'plan_is_active' => true,
            'used_on_count' => 0,
        ], $overrides);
    }

    /**
     * @param  Collection<int, int|string>|array<int, int|string>  $usageCounts
     * @return array<string, mixed>
     */
    private function mapNode(PricingNode $node, $usageCounts): array
    {
        $parentKey = $node->parent_id ? (string) $node->parent_id : null;
        $plan = $node->plan;

        return [
            'key' => (string) $node->id,
            'id' => $node->id,
            'parent_key' => $parentKey,
            'type' => $node->type->value,
            'plan_id' => $node->plan_id,
            'title' => $node->title,
            'is_active' => (bool) $node->is_active,
            'sort_order' => (int) $node->sort_order,
            'resolved_title' => $node->isGroup()
                ? ($node->title ?? 'New group')
                : ($plan?->title() ?? 'Untitled plan'),
            'starts_from' => $node->isPlan() ? $plan?->startsFrom() : null,
            'items_count' => $node->isPlan() && $plan
                ? ($plan->relationLoaded('items') ? $plan->items->count() : $plan->items()->count())
                : 0,
            'plan_is_active' => $node->isPlan() && $plan ? (bool) $plan->is_active : true,
            'used_on_count' => $node->plan_id
                ? (int) ($usageCounts[$node->plan_id] ?? 1)
                : 0,
        ];
    }

    /**
     * @param  Collection<int, int|string>|array<int, int|string>  $usageCounts
     * @return array<string, mixed>
     */
    private function planDraftPayload(PricingPlan $plan, $usageCounts): array
    {
        return [
            'type' => PricingNodeType::Plan->value,
            'plan_id' => $plan->id,
            'title' => null,
            'resolved_title' => $plan->title(),
            'starts_from' => $plan->startsFrom(),
            'items_count' => $plan->relationLoaded('items') ? $plan->items->count() : $plan->items()->count(),
            'plan_is_active' => (bool) $plan->is_active,
            'used_on_count' => (int) (($usageCounts[$plan->id] ?? 0) + 1),
        ];
    }

    private function planAlreadyInTree(int $planId): bool
    {
        return collect($this->items)
            ->contains(fn (array $item): bool => (int) ($item['plan_id'] ?? 0) === $planId);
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
        $planIds = [];

        foreach ($this->items as $item) {
            $level = $this->levelFor($item);

            if ($level > PricingNode::MAX_DEPTH) {
                $errors[] = 'Items cannot nest deeper than 2 levels.';
            }

            $type = PricingNodeType::tryFrom((string) ($item['type'] ?? ''));

            if ($type === PricingNodeType::Plan) {
                if (blank($item['plan_id'] ?? null)) {
                    $errors[] = 'Plan nodes require a linked plan.';
                }

                $planId = (int) ($item['plan_id'] ?? 0);

                if ($planId > 0) {
                    $planIds[] = $planId;
                }

                $childCount = collect($this->items)
                    ->filter(fn (array $child): bool => ($child['parent_key'] ?? null) === $item['key'])
                    ->count();

                if ($childCount > 0) {
                    $errors[] = 'Plans cannot contain children.';
                }

                $parentKey = $item['parent_key'] ?? null;

                if ($parentKey !== null) {
                    $parent = $this->itemByKey($parentKey);

                    if ($parent === null || ($parent['type'] ?? null) !== PricingNodeType::Group->value) {
                        $errors[] = 'Plans can only nest under groups.';
                    }
                }
            }

            if ($type === PricingNodeType::Group) {
                if (blank($item['title'] ?? null) && blank($item['resolved_title'] ?? null)) {
                    $errors[] = 'Groups require a title.';
                }

                if ($level > 1) {
                    $errors[] = 'Groups must stay at the top level.';
                }
            }
        }

        if (count($planIds) !== count(array_unique($planIds))) {
            $errors[] = 'Each plan can only appear once in this division tree.';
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
    private function persistPayload(array $item, int $divisionId, ?int $parentId): array
    {
        $type = PricingNodeType::from((string) $item['type']);

        return [
            'division_id' => $divisionId,
            'parent_id' => $parentId,
            'type' => $type->value,
            'plan_id' => $type === PricingNodeType::Plan ? ($item['plan_id'] ?? null) : null,
            'title' => $type === PricingNodeType::Group
                ? ($item['title'] ?? $item['resolved_title'] ?? 'New group')
                : null,
            'is_active' => (bool) ($item['is_active'] ?? true),
            'sort_order' => (int) ($item['sort_order'] ?? 0),
        ];
    }
}
