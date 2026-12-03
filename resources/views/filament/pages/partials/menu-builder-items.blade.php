@foreach ($nodes as $node)
    @php
        $isStructural = in_array($node['type'] ?? '', ['mega', 'group'], true);
        $isCollapsed = $isStructural && in_array($node['key'], $collapsedKeys ?? [], true);
        $typeLabel = match ($node['type'] ?? '') {
            'page' => 'Page',
            'link' => 'Link',
            'label' => 'Label',
            'mega' => 'Mega',
            'group' => 'Group',
            default => ucfirst((string) ($node['type'] ?? 'Item')),
        };
    @endphp
    <div
        class="menu-builder-item rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-800/60"
        data-key="{{ $node['key'] }}"
        wire:key="menu-item-{{ $node['key'] }}"
    >
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="menu-drag-handle cursor-grab rounded p-1 text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700" title="Drag">
                <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
            </button>

            @if ($isStructural)
                <button type="button" wire:click="toggleCollapsed('{{ $node['key'] }}')" class="rounded p-1 text-gray-500 hover:bg-gray-200 dark:hover:bg-gray-700" title="Collapse">
                    <x-filament::icon :icon="$isCollapsed ? 'heroicon-o-chevron-right' : 'heroicon-o-chevron-down'" class="h-4 w-4" />
                </button>
            @endif

            <span class="font-medium text-gray-950 dark:text-white">{{ $node['resolved_title'] ?: '(untitled)' }}</span>

            <span @class([
                'rounded px-1.5 py-0.5 text-xs font-semibold uppercase tracking-wide',
                'bg-violet-100 text-violet-800 dark:bg-violet-500/20 dark:text-violet-200' => ($node['type'] ?? '') === 'mega',
                'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200' => ($node['type'] ?? '') === 'group',
                'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200' => ! in_array($node['type'] ?? '', ['mega', 'group'], true),
            ])>{{ $typeLabel }}</span>

            @if ($node['has_warnings'] ?? false)
                <span title="Linked page is unpublished, missing, or deleted" class="text-amber-600">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-4 w-4" />
                </span>
            @endif

            <div class="ml-auto flex flex-wrap items-center gap-1">
                <x-filament::button size="xs" color="gray" wire:click="toggleActive('{{ $node['key'] }}')">
                    {{ ($node['is_active'] ?? true) ? 'Active' : 'Hidden' }}
                </x-filament::button>
                <x-filament::button size="xs" color="gray" wire:click="openEdit('{{ $node['key'] }}')">Edit</x-filament::button>

                <div x-data="{ open: false }" class="relative">
                    <x-filament::button size="xs" color="gray" x-on:click="open = !open">⋯</x-filament::button>
                    <div x-show="open" x-cloak x-on:click.outside="open = false" class="absolute end-0 z-10 mt-1 min-w-[9rem] rounded-lg border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-900">
                        <button type="button" wire:click="moveUp('{{ $node['key'] }}')" class="block w-full px-3 py-1.5 text-start text-sm hover:bg-gray-50 dark:hover:bg-gray-800">Move up</button>
                        <button type="button" wire:click="moveDown('{{ $node['key'] }}')" class="block w-full px-3 py-1.5 text-start text-sm hover:bg-gray-50 dark:hover:bg-gray-800">Move down</button>
                        <button type="button" wire:click="indent('{{ $node['key'] }}')" class="block w-full px-3 py-1.5 text-start text-sm hover:bg-gray-50 dark:hover:bg-gray-800">Indent</button>
                        <button type="button" wire:click="outdent('{{ $node['key'] }}')" class="block w-full px-3 py-1.5 text-start text-sm hover:bg-gray-50 dark:hover:bg-gray-800">Outdent</button>
                    </div>
                </div>

                <x-filament::button size="xs" color="danger" wire:click="deleteItem('{{ $node['key'] }}')">Delete</x-filament::button>
            </div>
        </div>

        @if (! $isCollapsed)
            <div
                class="menu-sortable mt-2 min-h-8 space-y-2 rounded-md border border-dashed border-transparent pl-4 transition hover:border-gray-300 dark:hover:border-gray-600"
                data-parent-key="{{ $node['key'] }}"
            >
                @include('filament.pages.partials.menu-builder-items', ['nodes' => $node['children'] ?? [], 'collapsedKeys' => $collapsedKeys ?? []])
            </div>
        @endif
    </div>
@endforeach