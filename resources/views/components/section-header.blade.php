@props([
    'eyebrow' => null,
    'title' => null,
    'intro' => null,
    'onAccent' => false,
])

@if (filled($eyebrow) || filled($title) || filled($intro))
    <div {{ $attributes->class(['max-w-[640px]']) }}>
        @if (filled($eyebrow))
            <p @class([
                'text-[13px] font-semibold uppercase tracking-[0.14em]',
                'text-white/80' => $onAccent,
                'ce-eyebrow' => ! $onAccent,
            ])>
                {{ $eyebrow }}
            </p>
        @endif

        @if (filled($title))
            <h2 @class([
                'ce-h2',
                'mt-2.5' => filled($eyebrow),
                'text-white' => $onAccent,
            ])>
                {{ $title }}
            </h2>
        @endif

        @if (filled($intro))
            <p @class([
                'mt-3.5 text-[17px]',
                'text-white/85' => $onAccent,
                'text-ink-soft' => ! $onAccent,
            ])>
                {{ $intro }}
            </p>
        @endif
    </div>
@endif
