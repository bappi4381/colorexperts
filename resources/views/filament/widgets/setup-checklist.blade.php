@php
    $items = $this->getItems();
    $progress = $this->getProgress();
@endphp

@if (! collect($items)->every(fn ($item) => $item['done']))
    <x-filament-widgets::widget>
        <x-filament::section>
            <x-slot name="heading">
                Setup checklist
            </x-slot>

            <x-slot name="description">
                {{ $progress }}% complete
            </x-slot>

            <div class="mb-4 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                <div
                    class="h-full rounded-full bg-primary-600 transition-all"
                    style="width: {{ $progress }}%;"
                ></div>
            </div>

            <ul class="space-y-2">
                @foreach ($items as $item)
                    <li class="flex items-center justify-between gap-3 text-sm">
                        <div class="flex items-center gap-2">
                            @if ($item['done'])
                                <x-heroicon-o-check-circle class="h-5 w-5 text-success-600" />
                            @else
                                <x-heroicon-o-ellipsis-horizontal-circle class="h-5 w-5 text-gray-400" />
                            @endif
                            <span @class(['line-through text-gray-400' => $item['done']])>
                                {{ $item['label'] }}
                            </span>
                        </div>

                        @if (! $item['done'] && filled($item['url']))
                            <x-filament::link :href="$item['url']" size="sm">
                                Open
                            </x-filament::link>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    </x-filament-widgets::widget>
@endif
