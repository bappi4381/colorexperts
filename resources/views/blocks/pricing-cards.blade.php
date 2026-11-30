@php
    use App\Enums\PageStatus;
    use App\Enums\PricingDisplayStyle;
    use App\Models\PricingPlan;
    use App\Services\PricingService;

    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $intro = $data['intro_text'] ?? '';
    $source = $data['source'] ?? ($data['selection_mode'] ?? 'division_tree');
    $layout = $data['layout'] ?? 'cards';
    $maxCount = $data['max_count'] ?? null;
    $bulkDiscountNote = $data['bulk_discount_note'] ?? null;
    $viewAllLabel = $data['view_all_label'] ?? 'View all pricing';
    $pricing = app(PricingService::class);

    if ($source === 'all_for_division') {
        $source = 'division_tree';
    }
    if ($source === 'selected') {
        $source = 'picked';
    }

    $plans = collect();
    $rollupPlanIds = [];

    if ($source === 'this_page' && isset($page)) {
        $plan = $pricing->plansForPage($page);
        if ($plan && $plan->is_active && $plan->page?->status === PageStatus::Published) {
            $plans = collect([$plan]);
        }
    } elseif ($source === 'child_pages' && isset($page)) {
        $childIds = $page->children()
            ->where('status', PageStatus::Published)
            ->pluck('id');

        $childPlans = PricingPlan::query()
            ->with(['items', 'tiers', 'media', 'page'])
            ->whereIn('page_id', $childIds)
            ->visible()
            ->get();

        $plans = $childPlans;
        $rollupPlanIds = $childPlans->pluck('id')->all();
    } elseif ($source === 'picked') {
        $ids = $data['pricing_plan_ids'] ?? $data['pricing_category_ids'] ?? [];
        $plans = $pricing->byIds(array_map('intval', $ids));
    } elseif ($source === 'featured') {
        $plans = PricingPlan::query()
            ->with(['items', 'tiers', 'media', 'page'])
            ->featured()
            ->visible()
            ->orderBy('id')
            ->get();
    } else {
        $tree = $pricing->tree($division);
        $groupId = $data['group_node_id'] ?? null;

        if ($groupId) {
            $findGroup = function (array $nodes) use (&$findGroup, $groupId): ?array {
                foreach ($nodes as $node) {
                    if (($node['id'] ?? null) == $groupId) {
                        return $node;
                    }
                    $found = $findGroup($node['children'] ?? []);
                    if ($found) {
                        return $found;
                    }
                }

                return null;
            };
            $group = $findGroup($tree);
            $nodes = $group['children'] ?? [];
        } else {
            $nodes = $tree;
        }

        $flatten = function (array $nodes) use (&$flatten): array {
            $out = [];
            foreach ($nodes as $node) {
                if (($node['type'] ?? null) === 'plan' && ($node['plan'] ?? null)) {
                    $out[] = $node['plan'];
                }
                foreach ($flatten($node['children'] ?? []) as $childPlan) {
                    $out[] = $childPlan;
                }
            }

            return $out;
        };

        $plans = collect($flatten($nodes));
    }

    if (filled($maxCount)) {
        $plans = $plans->take((int) $maxCount);
    }

    $freeTrialLabel = $data['free_trial_label'] ?? 'Free Trial';
    $contactLabel = $data['contact_label'] ?? 'Contact Us';
    $quoteLabel = $data['quote_label'] ?? 'Get a Quote';
    $viewAllUrl = $data['view_all_url'] ?? null;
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
