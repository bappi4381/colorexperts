@php
    use App\Enums\PricingDisplayStyle;
    use App\Services\PricingService;

    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $intro = $data['intro_text'] ?? '';
    $layout = $data['layout'] ?? 'cards';
    $bulkDiscountNote = $data['bulk_discount_note'] ?? null;
    $viewAllLabel = $data['view_all_label'] ?? 'View all pricing';
    $viewAllUrl = $data['view_all_url'] ?? null;
    $pricing = app(PricingService::class);
    $resolved = $pricing->resolveCardPlans($data, $division, $page ?? null);
    $plans = $resolved['plans'];
    $rollupPlanIds = $resolved['rollup_plan_ids'];
    $source = $data['source'] ?? ($data['selection_mode'] ?? 'division_tree');
    $freeTrialLabel = $data['free_trial_label'] ?? 'Free Trial';
    $contactLabel = $data['contact_label'] ?? 'Contact Us';
    $quoteLabel = $data['quote_label'] ?? 'Get a Quote';
@endphp

@if (! ($division?->isIt() ?? false))
    <x-block-section :data="$data" data-type="pricing_cards" class="block-pricing-cards">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$intro" />
        </div>

        @if ($layout === 'matrix')
            <div @class(['mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($intro)])>
                <x-price-matrix
                    :plans="$plans"
                    :division="$division ?? null"
                    :title="$sectionTitle ?: 'How we quote'"
                    :bulk-discount-note="$bulkDiscountNote"
                    :view-all-url="$viewAllUrl"
                    :view-all-label="$viewAllLabel"
                    :quote-label="$quoteLabel"
                />
            </div>
        @else
            <div @class([
                'grid gap-6 md:grid-cols-2 lg:grid-cols-3',
                'mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($intro),
            ])>
                @foreach ($plans as $plan)
                    @if ($plan->display_style === PricingDisplayStyle::Tiers || $plan->usesTiers())
                        <div class="md:col-span-2 lg:col-span-3">
                            <x-price-tiers
                                :plan="$plan"
                                :division="$division ?? null"
                                :quote-label="$quoteLabel"
                            />
                        </div>
                    @else
                        <x-price-list
                            :plan="$plan"
                            :division="$division ?? null"
                            :rollup-only="in_array($plan->id, $rollupPlanIds, true) && ($source === 'child_pages')"
                            :free-trial-label="$freeTrialLabel"
                            :contact-label="$contactLabel"
                            :quote-label="$quoteLabel"
                        />
                    @endif
                @endforeach
            </div>
        @endif
    </x-block-section>
@endif