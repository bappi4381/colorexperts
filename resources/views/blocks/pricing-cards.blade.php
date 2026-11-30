@php
    use App\Enums\PageStatus;
    use App\Models\PricingNode;
    use App\Models\PricingPlan;
    use App\Services\PricingService;

    $sectionTitle = $data['section_title'] ?? '';
    $intro = $data['intro_text'] ?? '';
    $source = $data['source'] ?? ($data['selection_mode'] ?? 'division_tree');
    $maxCount = $data['max_count'] ?? null;
    $pricing = app(PricingService::class);

    // Legacy D1 keys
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
            ->with(['items', 'media', 'page'])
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
            ->with(['items', 'media', 'page'])
            ->featured()
            ->visible()
            ->orderBy('id')
            ->get();
    } else {
        // division_tree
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
    $quoteLabel = $data['quote_label'] ?? 'Get A Quote';
    $detailsLabel = $data['details_label'] ?? 'View Details';
@endphp

<section class="block block-pricing-cards ce-container py-16 md:py-24" data-type="pricing_cards">
    @if (filled($sectionTitle))
        <h2 class="font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $sectionTitle }}</h2>
    @endif
    @if (filled($intro))
        <p class="mt-4 max-w-2xl text-ink-soft">{{ $intro }}</p>
    @endif

    <div class="mt-10 space-y-8">
        @foreach ($plans as $plan)
            <x-pricing.card
                :plan="$plan"
                :rollup-only="in_array($plan->id, $rollupPlanIds, true) && ($source === 'child_pages')"
                :free-trial-label="$freeTrialLabel"
                :contact-label="$contactLabel"
                :quote-label="$quoteLabel"
                :details-label="$detailsLabel"
            />
        @endforeach
    </div>
</section>
