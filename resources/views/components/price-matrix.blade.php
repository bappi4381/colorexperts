@props([
    'plans' => [],
    'categories' => null,
    'division' => null,
    'title' => 'How we quote',
    'viewAllUrl' => null,
    'viewAllLabel' => 'View all pricing',
    'bulkDiscountNote' => null,
    'quoteLabel' => 'Get a Quote',
])

@php
    use App\Models\PricingPlan;
    use Illuminate\Support\Collection;

    /** @var Collection<int, PricingPlan> $resolvedPlans */
    $resolvedPlans = collect($categories ?? $plans)
        ->filter(fn ($plan) => $plan instanceof PricingPlan)
        ->values();

    $columnNames = $resolvedPlans
        ->flatMap(fn (PricingPlan $plan) => $plan->tiers->pluck('name'))
        ->unique()
        ->values();

    if ($columnNames->isEmpty()) {
        $columnNames = collect(['Basic', 'Medium', 'Advanced']);
    }

    $quoteUrl = $division?->primaryCtaUrl() ?? '/get-a-quote';
    $pricingPageUrl = $viewAllUrl ?? (filled($division?->url_prefix) ? '/'.$division->url_prefix.'-pricing' : '/pricing-plan');
@endphp

<section {{ $attributes->class(['ce-price-matrix space-y-6']) }}>
    @if (filled($title))
        <h2 class="text-2xl font-bold tracking-tight text-ink md:text-3xl">{{ $title }}</h2>
    @endif

    <div class="overflow-x-auto rounded-lg border border-line bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-line bg-paper text-ink">
                <tr>
                    <th class="px-4 py-3 font-semibold">Service</th>
                    @foreach ($columnNames as $column)
                        <th class="px-4 py-3 font-semibold">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($resolvedPlans as $plan)
                    <tr class="border-b border-line last:border-b-0">
                        <th class="px-4 py-3 font-medium text-ink">{{ $plan->title() }}</th>
                        @foreach ($columnNames as $column)
                            @php
                                $tier = $plan->tiers->first(
                                    fn ($row) => strcasecmp((string) $row->name, (string) $column) === 0
                                );
                            @endphp
                            <td class="px-4 py-3 text-ink-soft">
                                @if ($tier)
                                    ${{ number_format((float) $tier->price, 0) }}{{ $tier->unit ?: '/hour' }}
                                @else
                                    —
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if (filled($bulkDiscountNote))
        <p class="text-sm font-semibold" style="color: var(--ce-accent);">{{ $bulkDiscountNote }}</p>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ $pricingPageUrl }}" class="ce-btn-outline">{{ $viewAllLabel }}</a>
        <a href="{{ $quoteUrl }}" class="ce-btn-primary">{{ $quoteLabel }}</a>
    </div>
</section>
