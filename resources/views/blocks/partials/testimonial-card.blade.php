@php
    $variant = $variant ?? 'grid';
    $meta = collect([
        $item['role'] ?? null,
        $item['country'] ?? null,
    ])->filter()->implode(' · ');
@endphp

<figure @class([
    'ce-testimonial-card',
    'border-t border-line pt-6' => $variant !== 'carousel',
    'h-full rounded-xl border border-line bg-paper/60 p-6 md:p-8' => $variant === 'carousel',
])>
    @if (! empty($item['rating']))
        <p class="mb-3 text-sm font-semibold tracking-wide text-accent" aria-label="Rating {{ $item['rating'] }} out of 5">
            {{ str_repeat('★', (int) $item['rating']) }}{{ str_repeat('☆', max(0, 5 - (int) $item['rating'])) }}
        </p>
    @endif

    <blockquote @class([
        'leading-relaxed text-ink',
        'text-base' => $variant !== 'carousel',
        'text-lg md:text-xl' => $variant === 'carousel',
    ])>“{{ $item['text'] ?? '' }}”</blockquote>

    <figcaption @class([
        'mt-6 flex items-center gap-3',
        'mt-8' => $variant === 'carousel',
    ])>
        @if (! empty($item['avatar_url']))
            <img
                src="{{ $item['avatar_url'] }}"
                alt=""
                @class([
                    'rounded-full object-cover',
                    'h-10 w-10' => $variant !== 'carousel',
                    'h-14 w-14' => $variant === 'carousel',
                ])
            >
        @endif
        <div>
            <p class="text-sm font-semibold text-ink">{{ $item['name'] ?? '' }}</p>
            @if (filled($meta))
                <p class="text-xs text-ink-soft">{{ $meta }}</p>
            @endif
        </div>
    </figcaption>
</figure>
