<x-filament-panels::page>
    <div
        class="space-y-4"
        x-data="{ previewOpen: @entangle('showPreview') }"
        wire:key="menu-builder-{{ $division }}-{{ $location }}"
    >
        <div class="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="min-w-[12rem]">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-200">Division</label>
                <select wire:model.live="division" class="mt-1 fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-600 dark:bg-gray-800">
                    @foreach ($this->divisionOptions() as $option)
                        <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[12rem]">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-200">Location</label>
                <select wire:model.live="location" class="mt-1 fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-600 dark:bg-gray-800">
                    @foreach ($this->locationOptions() as $option)
                        <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-filament::button wire:click="save" color="primary">
                    Save
                </x-filament::button>
                <x-filament::button wire:click="$set('showPreview', true)" color="gray">
                    Preview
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
            <p class="font-semibold">Each division has its own navigation.</p>
            <p class="mt-1">Select <strong>Image Editing</strong>, <strong>Video Production</strong>, or <strong>IT Services</strong> above — Main and Footer menus are stored separately per division. The public site only shows the menu for the division the visitor is browsing.</p>
            <p class="mt-3"><strong>Level 1:</strong> Top navigation items; only these can be mega menus.</p>
            <p class="mt-1"><strong>Level 2:</strong> Children under a level 1 item (dropdown or mega column).</p>
            <p class="mt-1"><strong>Level 3:</strong> Nested children under level 2; deepest allowed level.</p>
        </div>

        @if ($menuId === null)
            <div class="rounded-xl bg-rose-50 p-4 text-rose-800 ring-1 ring-rose-200 dark:bg-rose-950/40 dark:text-rose-100">
                No menu exists for this division and location. Menus are created by the seeder.
            </div>
        @else
            <div class="grid gap-4 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-4">
                    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">Add items</h2>

                        <div x-data="{ tab: 'pages' }" class="mt-4">
                            <div class="flex gap-2 border-b border-gray-200 pb-2 dark:border-gray-700">
                                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="tab === 'pages' ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-800'" @click="tab = 'pages'">Pages</button>
                                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="tab === 'link' ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-800'" @click="tab = 'link'">Custom link</button>
                                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="tab === 'label' ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-800'" @click="tab = 'label'">Label</button>
                                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="tab === 'mega' ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-800'" @click="tab = 'mega'">Mega</button>
                                <button type="button" class="rounded-lg px-3 py-1.5 text-sm" :class="tab === 'group' ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-800'" @click="tab = 'group'">Group</button>
                            </div>

                            <div class="mt-4 space-y-3" x-show="tab === 'pages'">
                                <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                    <input type="checkbox" wire:model.live="showAllDivisionPages" class="rounded border-gray-300">
                                    Show all divisions
                                </label>
                                <input
                                    type="search"
                                    wire:model.live.debounce.300ms="pageSearch"
                                    placeholder="Search pages in this division"
                                    class="fi-input block w-full rounded-lg border-gray-300 shadow-sm dark:border-gray-600 dark:bg-gray-800"
                                />

                                <div class="max-h-72 space-y-2 overflow-y-auto">
                                    @forelse ($this->searchablePages() as $page)
                                        <label class="flex items-start gap-2 rounded-lg border border-gray-200 p-2 dark:border-gray-700">
                                            <input type="checkbox" wire:model="selectedPageIds" value="{{ $page['id'] }}" class="mt-1 rounded border-gray-300">
                                            <span class="text-sm">
                                                <span class="font-medium">{{ $page['title'] }}</span>
                                                @if ($page['is_foreign'])
                                                    <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">{{ $page['division'] ?? 'Shared' }}</span>
                                                @elseif ($page['division'])
                                                    <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-200">{{ $page['division'] }}</span>
                                                @endif
                                                <span class="block text-xs text-gray-500">{{ $page['status'] }}</span>
                                            </span>
                                        </label>
                                    @empty
                                        <p class="text-sm text-gray-500">No pages matched.</p>
                                    @endforelse
                                </div>

                                <x-filament::button wire:click="addSelectedPages" size="sm">
                                    Add to menu
                                </x-filament::button>
                            </div>

                            <div class="mt-4 space-y-3" x-show="tab === 'link'" x-cloak>
                                {{ $this->addLinkForm }}
                                <x-filament::button wire:click="addCustomLink" size="sm">
                                    Add custom link
                                </x-filament::button>
                            </div>

                            <div class="mt-4 space-y-3" x-show="tab === 'label'" x-cloak>
                                {{ $this->addLabelForm }}
                                <x-filament::button wire:click="addLabel" size="sm">
                                    Add label
                                </x-filament::button>
                            </div>

                            <div class="mt-4 space-y-3" x-show="tab === 'mega'" x-cloak>
                                {{ $this->addMegaForm }}
                                <x-filament::button wire:click="addMega" size="sm">
                                    Add mega menu
                                </x-filament::button>
                            </div>

                            <div class="mt-4 space-y-3" x-show="tab === 'group'" x-cloak>
                                {{ $this->addGroupForm }}
                                <x-filament::button wire:click="addGroup" size="sm">
                                    Add group
                                </x-filament::button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-8">
                    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <h2 class="mb-3 text-base font-semibold text-gray-950 dark:text-white">Menu structure</h2>

                        <div
                            id="menu-sortable-root"
                            class="menu-sortable space-y-2"
                            data-parent-key=""
                            wire:ignore.self
                        >
                            @include('filament.pages.partials.menu-builder-items', ['nodes' => $this->nestedItems(), 'collapsedKeys' => $collapsedKeys])
                        </div>

                        @if ($items === [])
                            <p class="text-sm text-gray-500">This menu is empty. Add pages, links, or labels from the left panel.</p>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($editingKey)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/50 p-4">
                <div class="w-full max-w-lg rounded-xl bg-white p-5 shadow-xl dark:bg-gray-900">
                    <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Edit menu item</h3>
                    <div class="mt-4 space-y-3">
                        {{ $this->editForm }}
                    </div>
                    <div class="mt-5 flex justify-end gap-2">
                        <x-filament::button wire:click="closeEdit" color="gray" outlined>Cancel</x-filament::button>
                        <x-filament::button wire:click="saveEdit" color="primary">Apply</x-filament::button>
                    </div>
                </div>
            </div>
        @endif

        <div
            x-show="previewOpen"
            x-cloak
            class="fixed inset-0 z-50 flex justify-end bg-gray-950/40"
            @keydown.escape.window="previewOpen = false"
        >
            <div class="h-full w-full max-w-md overflow-y-auto bg-white p-5 shadow-xl dark:bg-gray-900" @click.outside="previewOpen = false">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-lg font-semibold">Menu preview</h3>
                    <button type="button" class="text-sm text-gray-500" @click="previewOpen = false">Close</button>
                </div>
                @include('filament.pages.partials.menu-builder-preview', ['nodes' => $this->previewTree()])
            </div>
        </div>
    </div>

    @assets
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
    @endassets

    @script
    <script>
        const destroyMenuSortables = () => {
            document.querySelectorAll('.menu-sortable').forEach((el) => {
                if (el._sortable) {
                    el._sortable.destroy();
                    el._sortable = null;
                }
            });
        };

        const collectMenuOrder = () => {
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

                    const nested = child.querySelector(':scope > .menu-sortable');
                    if (nested) {
                        walk(nested, child.dataset.key);
                    }
                });
            };

            const root = document.getElementById('menu-sortable-root');
            if (root) {
                walk(root, null);
            }

            return order;
        };

        const initMenuSortables = () => {
            if (typeof Sortable === 'undefined') {
                return;
            }

            destroyMenuSortables();

            document.querySelectorAll('.menu-sortable').forEach((el) => {
                el._sortable = Sortable.create(el, {
                    group: 'menu-builder',
                    draggable: '.menu-builder-item',
                    handle: '.menu-drag-handle',
                    animation: 150,
                    fallbackOnBody: true,
                    swapThreshold: 0.65,
                    emptyInsertThreshold: 28,
                    onEnd: () => {
                        $wire.reorderFromSortable(collectMenuOrder());
                    },
                });
            });
        };

        initMenuSortables();

        Livewire.hook('morph.updated', () => {
            queueMicrotask(() => initMenuSortables());
        });
    </script>
    @endscript
</x-filament-panels::page>
