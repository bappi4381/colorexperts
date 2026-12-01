@php
    use App\Services\PricingService;

    $blocks = $page->blocks ?? [];
    $hasHeroFirst = ($blocks[0]['type'] ?? null) === 'hero';
    $plan = app(PricingService::class)->plansForPage($page);
    $breadcrumbTrail = $subService ? $page->breadcrumbTrail() : collect();
    $siblings = $subService ? $page->siblingServices() : collect();
@endphp

<article>
    @if ($subService)
        @include('front.partials.service-breadcrumb', [
            'trail' => $breadcrumbTrail,
        ])
    @endif

    @if ($hasHeroFirst)
        @include('front.partials.render-blocks', [
            'page' => $page,
            'division' => $division,
            'blocks' => array_slice($blocks, 0, 1),
        ])
    @else
        <x-page-header
            :division="$division"
            :title="$page->title"
            :excerpt="$page->excerpt"
        />
    @endif

    @if ($siblings->isNotEmpty())
        <nav class="ce-container pb-6" aria-label="Related services">
            <ul class="flex flex-wrap gap-3 text-sm text-ink-soft">
                @foreach ($siblings as $sibling)
                    <li>
                        <a href="{{ $sibling->publicUrl() }}" class="underline-offset-2 hover:text-ink hover:underline">
                            {{ $sibling->title }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    @include('front.partials.render-blocks', [
        'page' => $page,
        'division' => $division,
        'blocks' => $hasHeroFirst ? array_slice($blocks, 1) : $blocks,
        'except' => ['cta_banner', 'faq', 'steps'],
    ])

    @if ($plan)
        @php
            $startsFrom = $plan->startsFrom();
            $priceTitle = $plan->usesTiers()
                ? $plan->title()
                : ($startsFrom !== null
                    ? 'Starts from $'.number_format((float) $startsFrom, 2)
                    : $plan->title());
        @endphp
        <x-section eyebrow="Pricing" :title="$priceTitle" intro="Sample pricing for this service." :alt="true">
            @if ($plan->usesTiers())
                <x-price-tiers :plan="$plan" :division="$division" />
            @else
                <div class="max-w-4xl">
                    <x-price-list :plan="$plan" :division="$division" />
                </div>
            @endif
        </x-section>
    @endif

    @include('front.partials.render-blocks', [
        'page' => $page,
        'division' => $division,
        'blocks' => $blocks,
        'only' => ['steps'],
    ])

    @include('front.partials.render-blocks', [
        'page' => $page,
        'division' => $division,
        'blocks' => $blocks,
        'only' => ['faq'],
    ])

    @include('front.partials.render-blocks', [
        'page' => $page,
        'division' => $division,
        'blocks' => $blocks,
        'only' => ['cta_banner'],
    ])
</article>