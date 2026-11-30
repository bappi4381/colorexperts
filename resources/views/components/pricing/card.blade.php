@props([
    'plan',
    'freeTrialLabel' => 'Free Trial',
    'contactLabel' => 'Contact Us',
    'quoteLabel' => 'Get A Quote',
    'detailsLabel' => 'View Details',
    'rollupOnly' => false,
])

@php
    use App\Enums\PricingButtonMode;
    use App\Enums\PricingMediaType;

    $title = $plan->title();
    $startsFrom = $plan->startsFrom();
    $unit = $plan->unit_label;
    $before = $plan->getFirstMediaUrl('before') ?: null;
    $after = $plan->getFirstMediaUrl('after') ?: null;
    $thumb = $plan->getFirstMediaUrl('thumbnail') ?: null;
    $detailsUrl = $plan->page?->publicUrl() ?? '#';
    $quoteUrl = '/quote';
    $primaryUrl = $plan->button_mode === PricingButtonMode::ContactAndQuote ? '/contact' : '/free-trial';
    $primaryLabel = $plan->button_mode === PricingButtonMode::ContactAndQuote ? $contactLabel : $freeTrialLabel;
    $items = $rollupOnly ? collect() : $plan->items;
@endphp

<article {{ $attributes->class(['ce-pricing-card overflow-hidden border border-line bg-white shadow-sm']) }}>
    <div
        class="border-b border-line bg-[#e8e8e8] px-5 py-3 md:px-6"
        @if ($plan->header_color) style="border-top: 4px solid {{ $plan->header_color }}" @endif
    >
        <h3 class="font-display text-xl font-extrabold tracking-tight text-ink md:text-2xl">
            {{ $title }}
        </h3>
    </div>

    <div class="grid gap-0 lg:grid-cols-12">
        <div class="border-b border-line p-4 md:p-5 lg:col-span-4 lg:border-b-0 lg:border-r">
            @if ($plan->media_type === PricingMediaType::Video)
                <div class="relative overflow-hidden rounded-lg bg-paper-deep aspect-[4/3]">
                    @if ($thumb)
                        <img src="{{ $thumb }}" alt="" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full items-center justify-center text-sm text-ink-soft">Video sample</div>
                    @endif
                    @if ($plan->video_url)
                        <a
                            href="{{ $plan->video_url }}"
                            target="_blank"
                            rel="noopener"
                            class="absolute inset-0 flex items-center justify-center bg-black/25"
                            aria-label="Play video for {{ $title }}"
                        >
                            <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-white text-ink shadow">
                                <svg class="ml-1 h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                        </a>
                    @endif
                </div>
            @else
                <div
                    class="ce-ba rounded-lg"
                    data-before-after
                    @if ($before) style="--ce-ba-before: url('{{ $before }}')" @endif
                >
                    @if ($after)
                        <img src="{{ $after }}" alt="{{ $title }} after" class="ce-ba-after">
                    @elseif ($before)
                        <img src="{{ $before }}" alt="{{ $title }}" class="ce-ba-after">
                    @else
                        <div class="flex aspect-square items-center justify-center bg-paper-deep text-sm text-ink-soft">
                            Before / after media
                        </div>
                    @endif

                    @if ($before && $after)
                        <div class="ce-ba-before" aria-hidden="true"></div>
                        <input
                            type="range"
                            min="0"
                            max="100"
                            value="50"
                            class="ce-ba-range"
                            aria-label="Compare before and after for {{ $title }}"
                        >
                        <div class="ce-ba-handle" aria-hidden="true"></div>
                        <span class="ce-ba-label ce-ba-label-before">BEFORE</span>
                        <span class="ce-ba-label ce-ba-label-after">AFTER</span>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex flex-col p-4 md:p-5 lg:col-span-8">
            <div class="grid gap-4 sm:grid-cols-3">
                @if ($startsFrom !== null)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Price starts from</p>
                        <p class="mt-1 text-3xl font-extrabold tracking-tight text-emerald-600">
                            {{ rtrim(rtrim($startsFrom, '0'), '.') }}$
                        </p>
                        @if ($unit)
                            <p class="mt-1 text-sm text-ink-soft">{{ $unit }}</p>
                        @endif
                    </div>
                @endif

                @if (filled($plan->daily_capacity))
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-soft">We can deliver</p>
                        <p class="mt-1 text-3xl font-extrabold tracking-tight text-emerald-600">
                            {{ $plan->daily_capacity }}
                        </p>
                        @if ($plan->capacity_label)
                            <p class="mt-1 text-sm text-ink-soft">{{ $plan->capacity_label }}</p>
                        @endif
                    </div>
                @endif

                @if ($plan->discount_percent)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-soft">Discount Upto</p>
                        <p class="mt-1 text-3xl font-extrabold tracking-tight text-emerald-600">
                            {{ $plan->discount_percent }}%
                        </p>
                        <p class="mt-1 text-sm text-ink-soft">on bulk order</p>
                    </div>
                @endif
            </div>

            @if ($items->isNotEmpty())
                <ul class="mt-6 grid gap-x-6 gap-y-2 sm:grid-cols-2">
                    @foreach ($items as $item)
                        <li @class([
                            'flex items-center gap-2 rounded px-2 py-1.5 text-sm',
                            'bg-sky-100' => $item->is_highlighted,
                        ])>
                            <span class="text-sky-600" aria-hidden="true">›</span>
                            <span class="min-w-0 flex-1 text-ink">{{ $item->label }}</span>
                            <span class="shrink-0 font-bold text-ink">${{ $item->price }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-auto flex flex-wrap items-center justify-center gap-3 pt-6">
                <a href="{{ $primaryUrl }}" class="inline-flex min-w-[8.5rem] items-center justify-center rounded bg-[#1e3a8a] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1e40af]">
                    {{ $primaryLabel }}
                </a>
                <a href="{{ $quoteUrl }}" class="inline-flex min-w-[8.5rem] items-center justify-center rounded bg-sky-400 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-500">
                    {{ $quoteLabel }}
                </a>
                <a href="{{ $detailsUrl }}" class="inline-flex min-w-[8.5rem] items-center justify-center rounded bg-[#1e3a8a] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1e40af]">
                    {{ $detailsLabel }}
                </a>
            </div>
        </div>
    </div>
</article>
