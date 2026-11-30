@props([
    'plan' => null,
    'category' => null,
    'division' => null,
    'showTiers' => true,
    'quoteLabel' => 'Get a Quote',
])

@php
    use App\Models\PricingPlan;

    /** @var PricingPlan $resolved */
    $resolved = $plan ?? $category;
    $title = $resolved->title();
    $tiers = $resolved->relationLoaded('tiers') ? $resolved->tiers : $resolved->tiers()->orderBy('sort_order')->get();
    $factors = collect($resolved->factors ?? [])->filter()->values();
    $factorsNote = filled($resolved->factors_note)
        ? $resolved->factors_note
        : 'Pricing varies based on the following factors:';
    $quoteUrl = $division?->primaryCtaUrl() ?? '/get-a-quote';
@endphp

<section {{ $attributes->class(['ce-price-tiers space-y-8']) }}>
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-ink md:text-3xl">{{ $title }}</h2>
    </div>

    @if ($showTiers && $tiers->isNotEmpty())
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($tiers as $tier)
                <article @class([
                    'ce-card flex flex-col p-6',
                    'bg-[color:var(--ce-accent)] text-white border-transparent' => $tier->is_featured,
                ])>
                    <h3 @class([
                        'text-lg font-semibold',
                        'text-white' => $tier->is_featured,
                        'text-ink' => ! $tier->is_featured,
                    ])>
                        {{ $tier->name }}
                    </h3>
                    <p @class([
                        'mt-4 text-4xl font-bold tracking-tight',
                        'text-white' => $tier->is_featured,
                        'text-ink' => ! $tier->is_featured,
                    ])>
                        ${{ number_format((float) $tier->price, 0) }}
                        @if (filled($tier->unit))
                            <span @class([
                                'text-base font-medium',
                                'text-white/80' => $tier->is_featured,
                                'text-ink-soft' => ! $tier->is_featured,
                            ])>{{ $tier->unit }}</span>
                        @endif
                    </p>
                </article>
            @endforeach
        </div>
    @endif

    @if ($factors->isNotEmpty())
        <div>
            <p class="text-sm font-semibold text-ink">{{ $factorsNote }}</p>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach ($factors as $factor)
                    <li class="flex items-start gap-2 text-sm text-ink-soft">
                        <span style="color: var(--ce-accent);" aria-hidden="true">›</span>
                        <span>{{ is_array($factor) ? ($factor['label'] ?? $factor['name'] ?? '') : $factor }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div>
        <a href="{{ $quoteUrl }}" class="ce-btn-primary">{{ $quoteLabel }}</a>
    </div>
</section>
