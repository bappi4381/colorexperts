@foreach ($nodes as $node)
    <div
        class="menu-builder-item rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-800/60"
        data-key="{{ $node['key'] }}"
        wire:key="menu-item-{{ $node['key'] }}"
    >
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="menu-drag-handle cursor-grab rounded p-1 text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700" title="Drag">
                <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
            </button>

            <span class="font-medium text-gray-950 dark:text-white">{{ $node['resolved_title'] ?: '(untitled)' }}</span>

            <span class="rounded bg-gray-200 px-1.5 py-0.5 text-xs uppercase tracking-wide text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                {{ $node['type'] }}
            </span>

            @if (($node['type'] ?? '') === 'mega')
                <span class="rounded bg-violet-100 px-1.5 py-0.5 text-xs text-violet-800 dark:bg-violet-500/20 dark:text-violet-200">Mega</span>
            @endif
            @if (($node['type'] ?? '') === 'group')
                <span class="rounded bg-sky-100 px-1.5 py-0.5 text-xs text-sky-800 dark:bg-sky-500/20 dark:text-sky-200">Group</span>
            @endif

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
                <x-filament::button size="xs" color="gray" wire:click="moveUp('{{ $node['key'] }}')">Up</x-filament::button>
                <x-filament::button size="xs" color="gray" wire:click="moveDown('{{ $node['key'] }}')">Down</x-filament::button>
                <x-filament::button size="xs" color="gray" wire:click="indent('{{ $node['key'] }}')">Indent</x-filament::button>
                <x-filament::button size="xs" color="gray" wire:click="outdent('{{ $node['key'] }}')">Outdent</x-filament::button>
                <x-filament::button size="xs" color="danger" wire:click="deleteItem('{{ $node['key'] }}')">Delete</x-filament::button>
            </div>
        </div>

        <div
            class="menu-sortable mt-2 min-h-8 space-y-2 rounded-md border border-dashed border-transparent pl-4 transition hover:border-gray-300 dark:hover:border-gray-600"
            data-parent-key="{{ $node['key'] }}"
        >
            @include('filament.pages.partials.menu-builder-items', ['nodes' => $node['children'] ?? []])
        </div>
    </div>
@endforeach
