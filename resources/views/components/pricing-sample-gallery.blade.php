@props([
    'samples' => collect(),
    'title' => '',
])

@php
    $pairs = collect($samples)
        ->map(function ($sample) {
            $before = $sample->beforeUrl();
            $after = $sample->afterUrl();

            if ($before === null && $after === null) {
                return null;
            }

            return [
                'before' => $before,
                'after' => $after,
                'caption' => $sample->caption,
            ];
        })
        ->filter()
        ->values();
@endphp

@if ($pairs->isNotEmpty())
    @if ($pairs->count() === 1)
        @php $pair = $pairs->first(); @endphp
        <div {{ $attributes }}>
            <x-before-after-pair
                :before="$pair['before']"
                :after="$pair['after']"
                :title="filled($pair['caption']) ? $pair['caption'] : $title"
                variant="side_by_side"
            />
        </div>
    @else
        <div
            {{ $attributes->class(['ce-pricing-sample-carousel']) }}
            data-pricing-sample-carousel
            tabindex="0"
            role="region"
            aria-roledescription="carousel"
            aria-label="Before and after samples for {{ $title }}"
        >
            <div class="ce-testimonial-track" data-pricing-sample-track>
                @foreach ($pairs as $index => $pair)
                    <div class="ce-testimonial-slide">
                        <x-before-after-pair
                            :before="$pair['before']"
                            :after="$pair['after']"
                            :title="filled($pair['caption']) ? $pair['caption'] : $title.' sample '.($index + 1)"
                            variant="side_by_side"
                        />
                    </div>
                @endforeach
            </div>

            <div class="mt-3 flex items-center justify-between gap-3">
                <button type="button" class="ce-testimonial-nav" data-pricing-sample-prev aria-label="Previous sample">
                    ‹
                </button>
                <div class="flex items-center gap-2" data-pricing-sample-dots></div>
                <button type="button" class="ce-testimonial-nav" data-pricing-sample-next aria-label="Next sample">
                    ›
                </button>
            </div>
        </div>
    @endif
@endif