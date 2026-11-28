<div
    x-data="{ open: false }"
    @click.outside="open = false"
    class="relative"
>
    <button
        type="button"
        @click="open = ! open"
        class="fi-btn relative inline-flex items-center justify-center gap-x-2 rounded-full px-3 py-1.5 text-sm font-semibold text-white shadow-sm outline-none transition duration-75 hover:opacity-90 focus-visible:ring-2"
        style="background-color: {{ $accent }};"
    >
        <span class="inline-flex h-2 w-2 rounded-full bg-white/90"></span>
        <span>{{ $label }}</span>
        <x-heroicon-m-chevron-down class="h-4 w-4" />
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.150ms
        class="absolute start-0 z-50 mt-2 min-w-[12rem] overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
    >
        <ul class="py-1">
            @foreach ($options as $option)
                <li>
                    <button
                        type="button"
                        wire:click="select(@js($option['value']))"
                        @click="open = false"
                        class="flex w-full items-center gap-x-2 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5 {{ (string) $current === (string) $option['value'] ? 'font-semibold' : '' }}"
                    >
                        <span
                            class="inline-flex h-2.5 w-2.5 rounded-full"
                            style="background-color: {{ $option['accent'] }};"
                        ></span>
                        <span>{{ $option['label'] }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</div>
