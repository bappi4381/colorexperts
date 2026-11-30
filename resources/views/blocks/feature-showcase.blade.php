@php
    use Illuminate\Support\Facades\Storage;

    $heading = $data['heading'] ?? '';
    $intro = $data['intro_text'] ?? '';
    $buttons = $data['buttons'] ?? [];
    $items = $data['items'] ?? [];
@endphp

<x-block-section :data="$data" data-type="feature_showcase" class="block-feature-showcase">
    <x-section-header :title="$heading" :intro="$intro" />

    @if (count($buttons))
        <div @class(['mt-6 flex flex-wrap gap-3', 'mt-6' => filled($heading) || filled($intro)])>
            @foreach ($buttons as $index => $button)
                <a href="{{ $button['url'] ?? '#' }}" class="{{ $index === 0 ? 'ce-btn-primary' : 'ce-btn-outline' }}">
                    {{ $button['label'] ?? '' }}
                </a>
            @endforeach
        </div>
    @endif

    <div @class(['mt-10 grid gap-6 md:grid-cols-2', 'mt-10' => filled($heading) || filled($intro) || count($buttons)])>
        @foreach ($items as $item)
            @php
                $title = $item['title'] ?? 'Sample';
                $before = filled($item['before_image'] ?? null)
                    ? Storage::disk('public')->url($item['before_image'])
                    : null;
                $after = filled($item['after_image'] ?? null)
                    ? Storage::disk('public')->url($item['after_image'])
                    : null;
            @endphp

            <article class="ce-card overflow-hidden">
                <x-before-after-pair
                    :before="$before"
                    :after="$after"
                    :title="$title"
                    variant="side_by_side"
                />
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-ink">{{ $title }}</h3>
                    @if (! empty($item['description']))
                        <p class="mt-2 text-[15px] text-ink-soft">{{ $item['description'] }}</p>
                    @endif
                    @if (! empty($item['link']))
                        <a href="{{ $item['link'] }}" class="mt-3 inline-block text-sm font-semibold" style="color: var(--ce-accent);">
                            Learn more →
                        </a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</x-block-section>
