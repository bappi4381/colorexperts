@props([
    'before' => null,
    'after' => null,
    'title' => 'Sample',
    'variant' => 'side_by_side',
])

@php
    $beforeAlt = trim($title.' before');
    $afterAlt = trim($title.' after');
    $hasBefore = filled($before);
    $hasAfter = filled($after);
    $useSlider = $variant === 'slider' && $hasBefore && $hasAfter;
@endphp

@if ($useSlider)
    <div
        class="ce-slider ce-ba ce-ba-wide relative overflow-hidden bg-paper"
        data-before-after
        style="--ce-ba-before: url('{{ $before }}'); --ce-ba-pos: 50%;"
    >
        <img src="{{ $after }}" alt="{{ $afterAlt }}" class="ce-ba-after ce-sweep-after h-full w-full object-cover" loading="lazy">
        <div class="ce-ba-before" aria-hidden="true"></div>
        <input
            type="range"
            min="0"
            max="100"
            value="50"
            class="ce-ba-range"
            aria-label="Compare before and after for {{ $title }}"
        >
        <div class="ce-ba-handle ce-sweep-line" aria-hidden="true"></div>
        <span class="ce-ba-label ce-ba-label-before">BEFORE</span>
        <span class="ce-ba-label ce-ba-label-after">AFTER</span>
    </div>
@else
    <div class="relative flex aspect-[4/3] overflow-hidden bg-paper">
        <div class="relative min-w-0 flex-1 bg-line">
            @if ($hasBefore)
                <img src="{{ $before }}" alt="{{ $beforeAlt }}" class="h-full w-full object-cover" loading="lazy">
            @else
                <div class="flex h-full items-center justify-center px-2 text-center text-xs text-ink-soft">[Before image]</div>
            @endif
            <span class="absolute left-2.5 top-2.5 rounded bg-ink px-2 py-0.5 text-[11px] font-semibold tracking-wide text-white">BEFORE</span>
        </div>
        <div class="relative min-w-0 flex-1 bg-paper">
            @if ($hasAfter)
                <img src="{{ $after }}" alt="{{ $afterAlt }}" class="h-full w-full object-cover" loading="lazy">
            @else
                <div class="flex h-full items-center justify-center px-2 text-center text-xs text-ink-soft">[After image]</div>
            @endif
            <span class="absolute right-2.5 top-2.5 rounded px-2 py-0.5 text-[11px] font-semibold tracking-wide text-white" style="background: var(--ce-accent)">AFTER</span>
        </div>
        <div class="absolute inset-y-0 left-1/2 w-0.5 -translate-x-1/2 bg-white" aria-hidden="true"></div>
    </div>
@endif
