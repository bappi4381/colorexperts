@php
    use App\Models\PricingCategory;

    $sectionTitle = $data['section_title'] ?? '';
    $intro = $data['intro_text'] ?? '';
    $mode = $data['selection_mode'] ?? 'all_for_division';
    $maxCount = $data['max_count'] ?? null;

    $query = PricingCategory::query()->active()->orderBy('sort_order')->orderBy('title');

    if ($mode === 'selected') {
        $ids = $data['pricing_category_ids'] ?? [];
        $query->whereIn('id', $ids);
        $byId = $query->get()->keyBy('id');
        $categories = collect($ids)->map(fn ($id) => $byId->get($id))->filter();
    } else {
        $divisionId = $division->id ?? null;
        if ($divisionId) {
            $query->forDivisionDisplay($divisionId);
        }
        $categories = $query->get();
    }

    if (filled($maxCount)) {
        $categories = $categories->take((int) $maxCount);
    }
@endphp

<section class="block block-pricing-cards ce-container py-16 md:py-24" data-type="pricing_cards">
    @if (filled($sectionTitle))
        <h2 class="font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $sectionTitle }}</h2>
    @endif
    @if (filled($intro))
        <p class="mt-4 max-w-2xl text-ink-soft">{{ $intro }}</p>
    @endif

    <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($categories as $category)
            <article class="border border-line bg-white p-6">
                <h3 class="font-display text-xl font-bold tracking-tight">{{ $category->title }}</h3>
                @if ($category->starts_from_price)
                    <p class="mt-3 text-2xl font-extrabold" style="color: var(--ce-accent);">
                        ${{ $category->starts_from_price }}
                        @if ($category->unit_label)
                            <span class="text-sm font-normal text-ink-soft">{{ $category->unit_label }}</span>
                        @endif
                    </p>
                @endif
            </article>
        @endforeach
    </div>
</section>
