@php
    use Illuminate\Support\Facades\Storage;

    $heading = $data['heading'] ?? '';
    $intro = $data['intro_text'] ?? '';
    $buttons = $data['buttons'] ?? [];
    $items = $data['items'] ?? [];
@endphp

<section class="block block-feature-showcase ce-container py-16 md:py-24" data-type="feature_showcase">
    @if (filled($heading))
        <h2 class="font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $heading }}</h2>
    @endif
    @if (filled($intro))
        <p class="mt-4 max-w-2xl text-ink-soft">{{ $intro }}</p>
    @endif

    @if (count($buttons))
        <div class="mt-6 flex flex-wrap gap-3">
            @foreach ($buttons as $index => $button)
                <a href="{{ $button['url'] ?? '#' }}" class="{{ $index === 0 ? 'ce-btn-primary' : 'ce-btn-ghost' }}">
                    {{ $button['label'] ?? '' }}
                </a>
            @endforeach
        </div>
    @endif

    <div class="mt-12 grid gap-10 md:grid-cols-2">
        @foreach ($items as $item)
            <article>
                <div class="grid grid-cols-2 gap-2">
                    @if (! empty($item['before_image']))
                        <img src="{{ Storage::disk('public')->url($item['before_image']) }}" alt="" class="aspect-[4/3] w-full object-cover">
                    @endif
                    @if (! empty($item['after_image']))
                        <img src="{{ Storage::disk('public')->url($item['after_image']) }}" alt="" class="aspect-[4/3] w-full object-cover">
                    @endif
                </div>
                <h3 class="mt-4 font-display text-xl font-bold tracking-tight">{{ $item['title'] ?? '' }}</h3>
                @if (! empty($item['description']))
                    <p class="mt-2 text-sm text-ink-soft">{{ $item['description'] }}</p>
                @endif
                @if (! empty($item['link']))
                    <a href="{{ $item['link'] }}" class="mt-3 inline-block text-sm font-semibold" style="color: var(--ce-accent);">Learn more</a>
                @endif
            </article>
        @endforeach
    </div>
</section>
