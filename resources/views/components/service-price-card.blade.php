@props([
    'page',
    'division' => null,
    'maxRows' => 4,
    'showSamples' => true,
    'accentIndex' => 1,
    'freeTrialLabel' => 'Free Trial',
    'quoteLabel' => 'Get a Quote',
])

@php
    use App\Enums\PricingDisplayStyle;
    use App\Models\Page;

    /** @var Page $page */
    $page->loadMissing(['pricingPlan.items', 'pricingPlan.tiers', 'pricingPlan.samples.media', 'division']);

    $plan = $page->pricingPlan;
    $division = $division ?? $page->division;
    $title = $plan?->title() ?: $page->title;
    $serviceUrl = url($page->publicUrl());
    $quoteBase = $division?->primaryCtaUrl() ?? '/get-a-quote';
    $quoteUrl = $quoteBase.(str_contains($quoteBase, '?') ? '&' : '?').'service='.urlencode($page->slug);
    $canQuote = (bool) ($division?->has_quote);

    $unit = $plan?->unit_label ?: 'per image';
    $startsFrom = $plan?->is_active ? $plan->startsFrom() : null;
    $usesTiers = $plan !== null && ($plan->display_style === PricingDisplayStyle::Tiers || $plan->usesTiers());

    $formatMoney = static function (?string $amount): ?string {
        if ($amount === null || $amount === '') {
            return null;
        }

        return '$'.number_format((float) $amount, 2, '.', '');
    };

    $startsFromLabel = $formatMoney($startsFrom);

    $rows = collect();
    if ($plan !== null && $plan->is_active) {
        if ($usesTiers) {
            $rows = $plan->tiers->map(fn ($tier) => [
                'label' => $tier->name,
                'price' => $formatMoney((string) $tier->price),
                'featured' => (bool) $tier->is_featured,
            ]);
        } else {
            $rows = $plan->items->map(fn ($item) => [
                'label' => $item->label,
                'price' => $formatMoney((string) $item->price),
                'featured' => (bool) $item->is_highlighted,
            ]);
        }
    }

    $maxRows = max(1, (int) $maxRows);
    $visibleRows = $rows->take($maxRows);
    $hasMoreRows = $rows->count() > $maxRows;
    $hasPriceBlock = $plan !== null && $plan->is_active && ($startsFromLabel || $rows->isNotEmpty());

    $samples = ($showSamples && $plan) ? $plan->samples : collect();
    $firstSample = $samples->first(fn ($sample): bool => filled($sample->beforeUrl()) || filled($sample->afterUrl()));
    $hasSample = $firstSample !== null;

    $accentToken = 'var(--ce-card-'.((($accentIndex - 1) % 3) + 1).')';
    if ($plan && filled($plan->header_color)) {
        $accentToken = $plan->header_color;
    }
@endphp

<article
    {{ $attributes->class(['ce-service-price-card ce-card flex h-full flex-col overflow-hidden']) }}
    style="--ce-card-accent: {{ $accentToken }};"
    data-service-price-card
    data-page-id="{{ $page->id }}"
>
    <a href="{{ $serviceUrl }}" class="ce-service-price-card__title-bar block px-4 py-3 text-center text-[15px] font-bold text-white no-underline hover:opacity-95">
        {{ $title }}
    </a>

    @if ($hasSample)
        <div class="border-b border-line">
            <x-before-after-pair
                :before="$firstSample->beforeUrl()"
                :after="$firstSample->afterUrl()"
                :title="filled($firstSample->caption) ? $firstSample->caption : $title"
                variant="slider"
            />
        </div>
    @endif

    <div class="flex flex-1 flex-col p-5">
        @if ($hasPriceBlock)
            @if ($startsFromLabel)
                <p class="text-center text-[12px] font-semibold uppercase tracking-wide text-ink-soft">Starts From</p>
                <p class="mt-1 text-center">
                    <span class="text-3xl font-bold text-ink">{{ $startsFromLabel }}</span>
                    <span class="ms-1 text-sm text-ink-soft">{{ $unit }}</span>
                </p>
            @endif

            @if ($visibleRows->isNotEmpty())
                <div class="mt-4 flex-1 text-[14px]">
                    @foreach ($visibleRows as $row)
                        <div @class([
                            'flex justify-between gap-3 border-t border-line py-2',
                            'border-b border-line' => $loop->last && ! $hasMoreRows,
                            'bg-paper/60 -mx-1 px-1' => $row['featured'] ?? false,
                        ])>
                            <span class="text-ink">{{ $row['label'] }}</span>
                            <strong class="shrink-0 text-ink">{{ $row['price'] }}</strong>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($hasMoreRows)
                <a href="{{ $serviceUrl }}" class="mt-2 text-center text-sm font-semibold hover:underline" style="color: var(--ce-card-accent);">
                    View all prices
                </a>
            @endif
        @endif

        <div @class(['mt-5 flex flex-wrap gap-2.5', 'mt-auto' => true])>
            @if ($canQuote && $hasPriceBlock)
                <a href="{{ $quoteUrl }}" class="ce-btn-outline min-h-11 flex-1 basis-[7.5rem]">
                    {{ $freeTrialLabel }}
                </a>
                <a href="{{ $quoteUrl }}" class="ce-btn-primary min-h-11 flex-1 basis-[7.5rem]">
                    {{ $quoteLabel }}
                </a>
            @elseif ($canQuote)
                <a href="{{ $quoteUrl }}" class="ce-btn-primary min-h-11 w-full">
                    {{ $quoteLabel }}
                </a>
            @endif
        </div>
    </div>
</article>
