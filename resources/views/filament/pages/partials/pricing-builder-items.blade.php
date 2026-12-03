@foreach ($nodes as $node)
    <div
        class="pricing-builder-item rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-800/60"
        data-key="{{ $node['key'] }}"
        wire:key="pricing-item-{{ $node['key'] }}"
    >
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="pricing-drag-handle cursor-grab rounded p-1 text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700" title="Drag">
                <x-filament::icon icon="heroicon-o-bars-3" class="h-4 w-4" />
            </button>

            <span class="font-medium text-gray-950 dark:text-white">{{ $node['resolved_title'] ?: '(untitled)' }}</span>

            <span class="rounded bg-gray-200 px-1.5 py-0.5 text-xs uppercase tracking-wide text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                {{ $node['type'] }}
            </span>

            @if (($node['type'] ?? '') === 'plan')
                @if (filled($node['starts_from'] ?? null))
                    <span class="text-xs text-gray-600 dark:text-gray-300">From {{ $node['starts_from'] }}</span>
                @endif
                <span class="text-xs text-gray-500">{{ $node['items_count'] ?? 0 }} items</span>
                <span class="text-xs {{ ($node['plan_is_active'] ?? true) ? 'text-emerald-600' : 'text-gray-400' }}">
                    {{ ($node['plan_is_active'] ?? true) ? 'Plan active' : 'Plan inactive' }}
                </span>
                <span class="text-xs text-gray-500">Used on {{ $node['used_on_count'] ?? 0 }}</span>
            @endif

            <div class="ml-auto flex flex-wrap items-center gap-1">
                <x-filament::button size="xs" color="gray" wire:click="toggleActive('{{ $node['key'] }}')">
                    {{ ($node['is_active'] ?? true) ? 'Active' : 'Hidden' }}
                </x-filament::button>
                @if (($node['type'] ?? '') === 'group')
                    <x-filament::button size="xs" color="gray" wire:click="openRenameGroup('{{ $node['key'] }}')">Rename</x-filament::button>
                    @if (! empty($node['id']) && \Illuminate\Support\Facades\Route::has('filament.admin.resources.pricing-nodes.edit'))
                        <x-filament::button
                            size="xs"
                            color="gray"
                            tag="a"
                            href="{{ \App\Filament\Resources\PricingNodeResource::getUrl('edit', ['record' => (int) $node['id']]) }}"
                        >
                            Samples
                        </x-filament::button>
                    @endif
                @elseif (! empty($node['plan_id']))
                    <x-filament::button
                        size="xs"
                        color="gray"
                        tag="a"
                        href="{{ $this->planEditUrl((int) $node['plan_id']) }}"
                    >
                        Edit
                    </x-filament::button>
                @endif
                <x-filament::button size="xs" color="gray" wire:click="moveUp('{{ $node['key'] }}')">Up</x-filament::button>
                <x-filament::button size="xs" color="gray" wire:click="moveDown('{{ $node['key'] }}')">Down</x-filament::button>
                <x-filament::button size="xs" color="gray" wire:click="indent('{{ $node['key'] }}')">Indent</x-filament::button>
                <x-filament::button size="xs" color="gray" wire:click="outdent('{{ $node['key'] }}')">Outdent</x-filament::button>
                <x-filament::button size="xs" color="danger" wire:click="removeFromTree('{{ $node['key'] }}')">Remove</x-filament::button>
            </div>
        </div>

        <div
            class="pricing-sortable mt-2 min-h-8 space-y-2 rounded-md border border-dashed border-transparent pl-4 transition hover:border-gray-300 dark:hover:border-gray-600"
            data-parent-key="{{ $node['key'] }}"
        >
            @include('filament.pages.partials.pricing-builder-items', ['nodes' => $node['children'] ?? []])
        </div>
    </div>
@endforeach