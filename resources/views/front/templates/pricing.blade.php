@php
    use App\Services\PricingService;

    $tree = app(PricingService::class)->tree($division);
@endphp

<article>
    <x-page-header
        :division="$division"
        :title="$page->title"
        :excerpt="$page->excerpt"
        class="border-b-0 bg-ink text-white [&_.ce-eyebrow]:text-white/70 [&_h1]:text-white [&_nav]:text-white/70 [&_p]:text-white/75"
    />

    <x-section :alt="true">
        <div class="space-y-10 md:space-y-14">
            @forelse ($tree as $node)
                @if (($node['type'] ?? null) === 'group')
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
                            @foreach ($node['children'] ?? [] as $child)
                                @if (($child['type'] ?? null) === 'plan' && ($child['plan'] ?? null))
                                    <x-price-list :plan="$child['plan']" :division="$division" />
                                @endif
                            @endforeach
                        </div>
                    </div>
                @elseif (($node['type'] ?? null) === 'plan' && ($node['plan'] ?? null))
                    <x-price-list :plan="$node['plan']" :division="$division" />
                @endif
            @empty
                <div class="rounded-lg border border-line bg-white p-8 md:p-12">
                    <h2 class="text-2xl font-bold tracking-tight">No pricing plans yet</h2>
                    <p class="mt-3 max-w-xl text-ink-soft">
                        Build the tree in Library → Pricing builder. This page renders active plans for the {{ $division->name }} division in builder order.
                    </p>
                </div>
            @endforelse
        </div>
    </x-section>

    @include('front.partials.render-blocks', [
        'page' => $page,
        'division' => $division,
        'blocks' => $page->blocks ?? [],
    ])
</article>
