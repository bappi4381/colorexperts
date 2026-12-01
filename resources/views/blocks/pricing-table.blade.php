@php
    use App\Services\PricingService;

    $source = $data['source'] ?? 'inline';
    $plans = $source === 'inline'
        ? collect()
        : app(PricingService::class)->resolveTablePlans($data, $division);
@endphp

@if ($source !== 'inline' && $plans->isNotEmpty())
    <x-block-section :data="$data" data-type="pricing_table" class="block-pricing-table">
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($plans as $plan)
                <x-price-list :plan="$plan" :division="$division" />
            @endforeach
        </div>
    </x-block-section>
@else
    <section class="block block-pricing-table ce-container py-16 md:py-24" data-type="pricing_table">
        <div class="max-w-3xl">
            <h2 class="font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $data['title'] ?? '' }}</h2>
            @if (! empty($data['starting_price']))
                <p class="mt-4 text-ink-soft">
                    Starting at
                    <span class="font-display text-3xl font-bold text-ink">{{ $data['starting_price'] }}</span>
                    @if (! empty($data['unit']))
                        <span class="text-sm">/ {{ $data['unit'] }}</span>
                    @endif
                </p>
            @endif
        </div>

        <div class="mt-10 grid gap-4 md:grid-cols-2">
            @foreach ($data['rows'] ?? ($data['items'] ?? []) as $row)
                <div @class([
                    'rounded-xl border p-5',
                    'border-[color:var(--ce-accent)] bg-white' => ! empty($row['highlight']),
                    'border-line bg-white' => empty($row['highlight']),
                ])>
                    <div class="flex items-baseline justify-between gap-4">
                        <p class="font-display text-lg font-bold">{{ $row['label'] ?? '' }}</p>
                        <p class="text-sm font-semibold" style="color: var(--ce-accent);">{{ $row['price'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        @if (! empty($data['buttons']))
            <div class="mt-8 flex flex-wrap gap-3">
                @foreach ($data['buttons'] as $index => $button)
                    <a href="{{ $button['url'] ?? '#' }}" class="{{ $index === 0 ? 'ce-btn-primary' : 'ce-btn-ink' }}">
                        {{ $button['label'] ?? '' }}
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endif