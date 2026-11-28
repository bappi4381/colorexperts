<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Quick actions
        </x-slot>

        <div class="flex flex-wrap gap-3">
            @foreach ($this->getActions() as $action)
                <x-filament::button
                    tag="a"
                    :href="$action['url']"
                    color="gray"
                    :icon="$action['icon']"
                >
                    {{ $action['label'] }}
                </x-filament::button>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
