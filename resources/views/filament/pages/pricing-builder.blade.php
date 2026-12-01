<x-filament-panels::page>
    <div class="space-y-4" wire:key="pricing-builder-{{ $division }}">
        <div class="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="min-w-[12rem]">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-200">Division</label>
                <select wire:model.live="division" class="mt-1 fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-600 dark:bg-gray-800">
                    @foreach ($this->divisionOptions() as $option)
                        <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-filament::button wire:click="save" color="primary">
                    Save
                </x-filament::button>
                <x-filament::button wire:click="discardChanges" color="gray" outlined>
                    Discard changes
                </x-filament::button>
            </div>
            @if ($isDirty)
                <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-800 dark:bg-amber-500/20 dark:text-amber-200">
                    Unsaved changes
                </span>
            @endif
        </div>

        <div class="rounded-xl bg-sky-50 p-4 text-sm text-sky-950 ring-1 ring-sky-200 dark:bg-sky-950/40 dark:text-sky-100 dark:ring-sky-900">
            <p><strong>Level 1:</strong> Top-level groups or standalone pricing plans.</p>
            <p class="mt-1"><strong>Level 2:</strong> Plans nested under a group only.</p>
        </div>

        <div class="grid gap-4 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-4">
                <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">Add to tree</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-filament::button wire:click="addGroup" size="sm">
                            Add group
                        </x-filament::button>
                        <x-filament::button color="gray" size="sm" outlined tag="button" x-on:click="$wire.mountAction('createPlan')">
                            Create pricing plan
                        </x-filament::button>
                    </div>
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        A pricing plan must link to a page. Use <strong>Create pricing plan</strong> to make both, or attach an existing page below.
                    </p>

                    <div class="mt-6" x-data="{ tab: 'pages' }">
                        <div class="flex gap-2 border-b border-gray-200 pb-2 dark:border-gray-700">
                            <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="tab === 'pages' ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-800'" @click="tab = 'pages'">Pages without plan</button>
                            <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="tab === 'foreign' ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-800'" @click="tab = 'foreign'">Other divisions</button>
                        </div>

                        <div class="mt-4 space-y-3" x-show="tab === 'pages'">
                            <div class="max-h-72 space-y-2 overflow-y-auto">
                                @forelse ($this->pagesWithoutPlan() as $page)
                                    <div class="flex items-center justify-between gap-2 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
                                        <span class="text-sm">
                                            <span class="font-medium">{{ $page['title'] }}</span>
                                            <span class="block text-xs text-gray-500">{{ $page['status'] }}</span>
                                        </span>
                                        <x-filament::button wire:click="addPlanForPage({{ $page['id'] }})" size="xs">
                                            Add plan
                                        </x-filament::button>
                                    </div>
                                @empty
                                    <p class="text-sm text-gray-500">No free pages left. Click <strong>Create pricing plan</strong> above to make a new one.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="mt-4 space-y-3" x-show="tab === 'foreign'" x-cloak>
                            <input
                                type="search"
                                wire:model.live.debounce.300ms="planSearch"
                                placeholder="Search plans from other divisions"
                                class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-600 dark:bg-gray-800"
                            />
                            <div class="max-h-72 space-y-2 overflow-y-auto">
                                @forelse ($this->searchableForeignPlans() as $plan)
                                    <label class="flex items-start gap-2 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
                                        <input type="checkbox" wire:model="selectedPlanIds" value="{{ $plan['id'] }}" class="mt-1 rounded border-gray-300">
                                        <span class="text-sm">
                                            <span class="font-medium">{{ $plan['title'] }}</span>
                                            @if ($plan['division'])
                                                <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">{{ $plan['division'] }}</span>
                                            @endif
                                            <span class="block text-xs text-gray-500">
                                                @if ($plan['from'])
                                                    From {{ $plan['from'] }} ·
                                                @endif
                                                {{ $plan['items_count'] }} items
                                            </span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-sm text-gray-500">No plans matched.</p>
                                @endforelse
                            </div>
                            <x-filament::button wire:click="addSelectedPlans" size="sm">
                                Add selected plans
                            </x-filament::button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-8">
                <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <h2 class="mb-3 text-base font-semibold text-gray-950 dark:text-white">Pricing structure</h2>

                    <div
                        id="pricing-sortable-root"
                        class="pricing-sortable space-y-2"
                        data-parent-key=""
                        wire:ignore.self
                    >
                        @include('filament.pages.partials.pricing-builder-items', ['nodes' => $this->nestedItems()])
                    </div>

                    @if ($items === [])
                        <p class="text-sm text-gray-500">This division has no pricing nodes yet. Add a group or plan from the left.</p>
                    @endif
                </div>
            </div>
        </div>

        @if ($editingGroupKey)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/50 p-4">
                <div class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl dark:bg-gray-900">
                    <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Rename group</h3>
                    <div class="mt-4 space-y-3">
                        {{ $this->renameGroupForm }}
                    </div>
                    <div class="mt-5 flex justify-end gap-2">
                        <x-filament::button wire:click="closeRenameGroup" color="gray" outlined>Cancel</x-filament::button>
                        <x-filament::button wire:click="saveRenameGroup" color="primary">Apply</x-filament::button>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @assets
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
    @endassets

    @script
    <script>
        const destroyPricingSortables = () => {
            document.querySelectorAll('.pricing-sortable').forEach((el) => {
                if (el._sortable) {
                    el._sortable.destroy();
                    el._sortable = null;
                }
            });
        };

        const collectPricingOrder = () => {
            const order = [];

            const walk = (container, parentKey) => {
                Array.from(container.children).forEach((child) => {
                    if (! child.dataset?.key) {
                        return;
                    }

                    order.push({
                        key: child.dataset.key,
                        parent_key: parentKey || null,
                    });

                    const nested = child.querySelector(':scope > .pricing-sortable');
                    if (nested) {
                        walk(nested, child.dataset.key);
                    }
                });
            };

            const root = document.getElementById('pricing-sortable-root');
            if (root) {
                walk(root, null);
            }

            return order;
        };

        const initPricingSortables = () => {
            if (typeof Sortable === 'undefined') {
                return;
            }

            destroyPricingSortables();

            document.querySelectorAll('.pricing-sortable').forEach((el) => {
                el._sortable = Sortable.create(el, {
                    group: 'pricing-builder',
                    draggable: '.pricing-builder-item',
                    handle: '.pricing-drag-handle',
                    animation: 150,
                    fallbackOnBody: true,
                    swapThreshold: 0.65,
                    emptyInsertThreshold: 28,
                    onEnd: () => {
                        $wire.reorderFromSortable(collectPricingOrder());
                    },
                });
            });
        };

        initPricingSortables();

        Livewire.hook('morph.updated', () => {
            queueMicrotask(() => initPricingSortables());
        });
    </script>
    @endscript
</x-filament-panels::page>