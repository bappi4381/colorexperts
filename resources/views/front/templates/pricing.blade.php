@php
    use App\Services\PricingService;

    $pageModel = app(PricingService::class)->pageViewModel($division);
    $entries = $pageModel['entries'];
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
                @foreach ($entries as $entry)
                    @switch($entry['type'])
                        @case('shared_matrix')
                            <x-price-matrix
                                :plans="$entry['plans']"
                                :division="$division"
                                title="How we quote"
                            />
                            @break

                        @case('tier_summary')
                        @case('tier')
                        @case('list')
                            @php
                                $plan = $entry['plan'];
                                $servicePage = $plan->relationLoaded('page') ? $plan->page : $plan->page()->first();
                            @endphp
                            @if ($servicePage)
                                <div class="mx-auto max-w-md">
                                    <x-service-price-card
                                        :page="$servicePage->setRelation('pricingPlan', $plan)"
                                        :division="$division"
                                    />
                                </div>
                            @endif
                            @break

                        @case('group')
                            <div class="space-y-6" data-pricing-group>
                                <div>
                                    <h2 class="text-2xl font-bold tracking-tight text-ink md:text-3xl">
                                        {{ $entry['title'] }}
                                    </h2>
                                    @if (! empty($entry['starts_from']))
                                        <p class="mt-1 text-sm text-ink-soft">
                                            Starts from
                                            <span class="font-semibold text-ink">${{ number_format((float) $entry['starts_from'], 2) }}</span>
                                        </p>
                                    @endif
                                </div>

                                <x-pricing-sample-gallery
                                    :samples="$entry['samples']"
                                    :title="$entry['title'] ?? 'Group'"
                                    class="max-w-3xl"
                                />

                                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($entry['children'] as $child)
                                        @php
                                            $childPlan = $child['plan'] ?? null;
                                            $childPage = $childPlan
                                                ? ($childPlan->relationLoaded('page') ? $childPlan->page : $childPlan->page()->first())
                                                : null;
                                        @endphp
                                        @if ($childPage && $childPlan)
                                            <x-service-price-card
                                                :page="$childPage->setRelation('pricingPlan', $childPlan)"
                                                :division="$division"
                                                :accent-index="$loop->iteration"
                                            />
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                            @break
                    @endswitch
                @endforeach

                @if ($entries === [] || ($pageModel['is_empty'] ?? false))
                    <div class="rounded-lg border border-line bg-white p-8 md:p-12">
                        <h2 class="text-2xl font-bold tracking-tight">No pricing plans yet</h2>
                        <p class="mt-3 max-w-xl text-ink-soft">
                            Build the tree in Library → Pricing builder, and attach plans to service pages.
                        </p>
                    </div>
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
