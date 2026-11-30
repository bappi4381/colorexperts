@php
    use App\Services\PricingService;

    $tree = app(PricingService::class)->tree($division);
@endphp

<section class="ce-pricing-plan-banner bg-ink text-white">
    <div class="ce-container py-16 md:py-20">
        <p class="ce-eyebrow text-white/70">{{ $division->name }}</p>
        <h1 class="mt-3 font-display text-4xl font-extrabold tracking-tight md:text-5xl">
            {{ $page->title }}
        </h1>
        @if ($page->excerpt)
            <p class="mt-4 max-w-3xl text-lg text-white/75">{{ $page->excerpt }}</p>
        @endif
    </div>
</section>

<section class="ce-pricing-plan bg-paper py-12 md:py-16">
    <div class="ce-container space-y-10 md:space-y-14">
        @forelse ($tree as $node)
            @if (($node['type'] ?? null) === 'group')
                <div class="space-y-6">
                    <div>
                        <h2 class="font-display text-2xl font-extrabold tracking-tight text-ink md:text-3xl">
                            {{ $node['title'] }}
                        </h2>
                        @if (! empty($node['starts_from']))
                            <p class="mt-1 text-sm text-ink-soft">
                                Starts from
                                <span class="font-semibold text-ink">${{ $node['starts_from'] }}</span>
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
            <div class="rounded-2xl border border-line bg-white p-8 md:p-12">
                <h2 class="font-display text-2xl font-bold tracking-tight">No pricing plans yet</h2>
                <p class="mt-3 max-w-xl text-ink-soft">
                    Build the tree in Library → Pricing builder. This page renders active plans for the {{ $division->name }} division in builder order.
                </p>
            </div>
        @endforelse
    </div>
</section>

@if (! blank($page->blocks ?? []))
    @foreach ($page->blocks as $index => $block)
        @php
            $type = $block['type'] ?? null;
            $data = $block['data'] ?? [];
            $view = null;
            $blockInstance = null;

            if (is_string($type) && $type !== '') {
                try {
                    $blockInstance = app(\App\Blocks\BlockRegistry::class)->get($type);
                    $view = $blockInstance->view();
                } catch (\InvalidArgumentException) {
                    $view = null;
                }
            }

            $isHidden = $blockInstance?->isHidden($data) ?? (bool) ($data['hidden'] ?? false);
        @endphp

        @if (! $isHidden && $view && view()->exists($view))
            @include($view, [
                'data' => $data,
                'division' => $division,
                'page' => $page,
                'isFirst' => false,
            ])
        @endif
    @endforeach
@endif
