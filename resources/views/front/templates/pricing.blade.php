@php
    use App\Enums\PricingDisplayStyle;
    use App\Services\PricingService;

    $tree = app(PricingService::class)->tree($division);

    $flattenPlans = function (array $nodes) use (&$flattenPlans): array {
        $out = [];
        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'plan' && ($node['plan'] ?? null)) {
                $out[] = $node['plan'];
            }
            foreach ($flattenPlans($node['children'] ?? []) as $child) {
                $out[] = $child;
            }
        }

        return $out;
    };

    $plans = collect($flattenPlans($tree));
    $tierPlans = $plans->filter(fn ($plan) => $plan->display_style === PricingDisplayStyle::Tiers)->values();
    $listPlans = $plans->reject(fn ($plan) => $plan->display_style === PricingDisplayStyle::Tiers)->values();

    $tierSignatures = $tierPlans->map(fn ($plan) => $plan->tierPriceSignature())->unique()->values();
    $useSharedMatrix = $tierPlans->count() > 1 && $tierSignatures->count() === 1;
@endphp

<article>
    <x-page-header
        :division="$division"
        :title="$page->title"
        :excerpt="$page->excerpt"
        class="border-b-0 bg-ink text-white [&_.ce-eyebrow]:text-white/70 [&_h1]:text-white [&_nav]:text-white/70 [&_p]:text-white/75"
    />

    @if ($division->isIt())
        <x-section>
            <p class="text-ink-soft">Pricing is not available for IT Services.</p>
        </x-section>
    @else
        <x-section :alt="true">
            <div class="space-y-14">
                @if ($useSharedMatrix)
                    <x-price-matrix
                        :plans="$tierPlans"
                        :division="$division"
                        title="How we quote"
                    />

                    @foreach ($tierPlans as $plan)
                        <x-price-tiers
                            :plan="$plan"
                            :division="$division"
                            :show-tiers="false"
                        />
                    @endforeach
                @else
                    @foreach ($tierPlans as $plan)
                        <x-price-tiers :plan="$plan" :division="$division" />
                    @endforeach
                @endif

                @if ($listPlans->isNotEmpty())
                    @php
                        $grouped = collect($tree);
                    @endphp

                    @forelse ($grouped as $node)
                        @if (($node['type'] ?? null) === 'group')
                            @php
                                $groupListPlans = collect($node['children'] ?? [])
                                    ->filter(fn ($child) => ($child['type'] ?? null) === 'plan'
                                        && ($child['plan'] ?? null)
                                        && $child['plan']->display_style !== PricingDisplayStyle::Tiers)
                                    ->values();
                            @endphp
                            @if ($groupListPlans->isNotEmpty())
                                <div class="space-y-6">
                                    <div>
                                        <h2 class="text-2xl font-bold tracking-tight text-ink md:text-3xl">
                                            {{ $node['title'] }}
                                        </h2>
                                        @if (! empty($node['starts_from']))
                                            <p class="mt-1 text-sm text-ink-soft">
                                                Starts from
                                                <span class="font-semibold text-ink">${{ number_format((float) $node['starts_from'], 2) }}</span>
                                            </p>
                                        @endif
                                    </div>
                                    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($groupListPlans as $child)
                                            <x-price-list :plan="$child['plan']" :division="$division" />
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @elseif (($node['type'] ?? null) === 'plan' && ($node['plan'] ?? null) && $node['plan']->display_style !== PricingDisplayStyle::Tiers)
                            <x-price-list :plan="$node['plan']" :division="$division" />
                        @endif
                    @empty
                        @if ($tierPlans->isEmpty())
                            <div class="rounded-lg border border-line bg-white p-8 md:p-12">
                                <h2 class="text-2xl font-bold tracking-tight">No pricing plans yet</h2>
                                <p class="mt-3 max-w-xl text-ink-soft">
                                    Build the tree in Library → Pricing builder.
                                </p>
                            </div>
                        @endif
                    @endforelse
                @endif
            </div>
        </x-section>
    @endif

    @include('front.partials.render-blocks', [
        'page' => $page,
        'division' => $division,
        'blocks' => $page->blocks ?? [],
    ])
</article>
