@php
    $variant = $variant ?? 'grid';
    $metaParts = collect([
        $item['role'] ?? null,
        $item['company'] ?? ($item['country'] ?? null),
    ])->filter();
    $meta = $metaParts->implode(', ');
@endphp

<figure class="ce-card flex h-full flex-col p-7">
    @if (! empty($item['rating']))
        <p class="mb-3 text-sm font-semibold tracking-wide" style="color: var(--ce-accent);" aria-label="Rating {{ $item['rating'] }} out of 5">
            {{ str_repeat('★', (int) $item['rating']) }}{{ str_repeat('☆', max(0, 5 - (int) $item['rating'])) }}
        </p>
    @endif

    <blockquote class="m-0 flex-1 text-[17px] leading-relaxed text-ink">
        {{ $item['text'] ?? '' }}
    </blockquote>

    <figcaption class="mt-5 flex items-center gap-3 text-sm">
        @if (! empty($item['avatar_url']))
            <img
                src="{{ $item['avatar_url'] }}"
                alt="{{ filled($item['name'] ?? null) ? $item['name'] : 'Client' }}"
                class="h-10 w-10 rounded-full object-cover"
            >
        @endif
        <div>
            <strong class="font-semibold text-ink">{{ $item['name'] ?? '' }}</strong>
            @if (filled($meta))
                <span class="text-ink-soft">, {{ $meta }}</span>
            @endif
        </div>
    </figcaption>
</figure>
