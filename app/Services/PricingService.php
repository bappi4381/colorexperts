<?php

namespace App\Services;

use App\Enums\PageStatus;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingNodeType;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Models\PricingSample;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PricingService
{
    private const CACHE_TTL_SECONDS = 3600;

    public function plansForPage(Page|int $page): ?PricingPlan
    {
        $pageId = $page instanceof Page ? $page->id : $page;

        $planId = Cache::remember(
            $this->pageCacheKey($pageId),
            self::CACHE_TTL_SECONDS,
            fn (): ?int => PricingPlan::query()->where('page_id', $pageId)->value('id'),
        );

        if ($planId === null) {
            return null;
        }

        return PricingPlan::query()
            ->with(['items', 'tiers', 'media', 'samples.media', 'page.division'])
            ->find($planId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function tree(Division|int $division): array
    {
        $divisionId = $division instanceof Division ? $division->id : $division;

        $cached = Cache::remember(
            $this->treeCacheKey($divisionId),
            self::CACHE_TTL_SECONDS,
            function () use ($divisionId): array {
                $nodes = PricingNode::query()
                    ->where('division_id', $divisionId)
                    ->where('is_active', true)
                    ->with(['plan.items', 'plan.tiers', 'plan.media', 'plan.samples.media', 'samples.media'])
                    ->orderBy('sort_order')
                    ->get();

                return $this->buildTreeSkeleton($nodes);
            },
        );

        return $this->hydrateTree($cached);
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, PricingPlan>
     */
    public function byIds(array $ids): Collection
    {
        $ids = array_values(array_unique(array_filter($ids)));

        if ($ids === []) {
            return collect();
        }

        $plans = PricingPlan::query()
            ->with(['items', 'tiers', 'media', 'samples.media', 'page.division'])
            ->whereIn('id', $ids)
            ->visible()
            ->get()
            ->keyBy('id');

        return collect($ids)->map(fn (int $id) => $plans->get($id))->filter()->values();
    }

    public function fromPriceForPage(Page|int $page): ?string
    {
        $plan = $this->plansForPage($page);

        if ($plan === null || ! $plan->is_active) {
            return null;
        }

        if ($plan->page?->status !== PageStatus::Published) {
            return null;
        }

        return $plan->startsFrom();
    }

    /**
     * Marketing label for services_grid cards, e.g. "From $0.49 per image".
     */
    public function formattedStartsFromForPage(Page|int $page): ?string
    {
        $plan = $this->plansForPage($page);

        if ($plan === null || ! $plan->is_active) {
            return null;
        }

        $pageModel = $page instanceof Page ? $page : $plan->page;

        if ($pageModel !== null && $pageModel->status !== PageStatus::Published) {
            return null;
        }

        $startsFrom = $plan->startsFrom();

        if ($startsFrom === null) {
            return null;
        }

        $unit = filled($plan->unit_label) ? (string) $plan->unit_label : 'per image';

        return 'From $'.number_format((float) $startsFrom, 2).' '.$unit;
    }

    public function forget(?int $divisionId = null, ?int $pageId = null): void
    {
        if ($pageId !== null) {
            Cache::forget($this->pageCacheKey($pageId));
        }

        if ($divisionId !== null) {
            Cache::forget($this->treeCacheKey($divisionId));

            return;
        }

        $this->forgetAll();
    }

    public function forgetAll(): void
    {
        foreach (Division::query()->pluck('id') as $divisionId) {
            Cache::forget($this->treeCacheKey((int) $divisionId));
        }

        foreach (PricingPlan::query()->pluck('page_id') as $pageId) {
            Cache::forget($this->pageCacheKey((int) $pageId));
        }
    }

    public function forgetPlan(PricingPlan $plan): void
    {
        Cache::forget($this->pageCacheKey((int) $plan->page_id));

        foreach ($plan->nodes()->pluck('division_id') as $divisionId) {
            Cache::forget($this->treeCacheKey((int) $divisionId));
        }

        if ($plan->division_id) {
            Cache::forget($this->treeCacheKey((int) $plan->division_id));
        }
    }

    /**
     * Eager-load selected service pages (plan, items, tiers, samples) in the given order.
     * Uses existing pricing.page.* keys so observers that call forget()/forgetPlan() stay correct.
     *
     * @param  list<int|string>  $pageIds
     * @return Collection<int, Page>
     */
    public function resolveServiceCardPages(array $pageIds): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $pageIds))));

        if ($ids === []) {
            return collect();
        }

        foreach ($ids as $pageId) {
            Cache::remember(
                $this->pageCacheKey($pageId),
                self::CACHE_TTL_SECONDS,
                fn (): ?int => PricingPlan::query()->where('page_id', $pageId)->value('id'),
            );
        }

        $pages = Page::query()
            ->with([
                'division',
                'pricingPlan.items',
                'pricingPlan.tiers',
                'pricingPlan.samples.media',
            ])
            ->whereIn('id', $ids)
            ->where('status', PageStatus::Published)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id): ?Page => $pages->get($id))
            ->filter()
            ->values();
    }

    /**
     * Service pages linked to plans in Pricing Builder tree order (groups flattened).
     *
     * @return Collection<int, Page>
     */
    public function servicePagesInTreeOrder(Division $division): Collection
    {
        $plans = $this->flattenPlansFromTree($this->tree($division));

        return collect($plans)
            ->map(function (PricingPlan $plan): ?Page {
                $page = $plan->relationLoaded('page') ? $plan->page : $plan->page()->first();

                if ($page === null || $page->status !== PageStatus::Published) {
                    return null;
                }

                if (! $page->relationLoaded('pricingPlan')) {
                    $page->setRelation('pricingPlan', $plan);
                }

                return $page;
            })
            ->filter()
            ->values();
    }

    public function startsFromRollup(PricingNode $node): ?string
    {
        if ($node->isPlan()) {
            return $node->plan?->startsFrom();
        }

        if (! $node->isGroup()) {
            return null;
        }

        $prices = $this->collectChildPlanPrices($node);

        if ($prices->isEmpty()) {
            return null;
        }

        return number_format($prices->min(), 2, '.', '');
    }

    /**
     * @return Collection<int, float>
     */
    private function collectChildPlanPrices(PricingNode $group): Collection
    {
        $children = $group->relationLoaded('children')
            ? $group->children
            : $group->children()->with(['plan.items', 'plan.tiers'])->get();

        return $children
            ->filter(fn (PricingNode $child): bool => $child->is_active && $child->isPlan() && $child->plan)
            ->map(fn (PricingNode $child): ?string => $child->plan?->startsFrom())
            ->filter()
            ->map(fn (string $price): float => (float) $price)
            ->values();
    }

    /**
     * @param  array<string, mixed>  $blockData
     * @return array{plans: Collection<int, PricingPlan>, rollup_plan_ids: list<int>}
     */
    public function resolveCardPlans(array $blockData, Division $division, ?Page $page = null): array
    {
        $source = $blockData['source'] ?? ($blockData['selection_mode'] ?? 'division_tree');

        if ($source === 'all_for_division') {
            $source = 'division_tree';
        }

        if ($source === 'selected') {
            $source = 'picked';
        }

        $plans = collect();
        $rollupPlanIds = [];

        if ($source === 'this_page' && $page !== null) {
            $plan = $this->plansForPage($page);
            if ($plan !== null && $plan->is_active && $plan->page?->status === PageStatus::Published) {
                $plans = collect([$plan]);
            }
        } elseif ($source === 'child_pages' && $page !== null) {
            $childIds = $page->children()
                ->where('status', PageStatus::Published)
                ->pluck('id');

            $childPlans = PricingPlan::query()
                ->with(['items', 'tiers', 'media', 'samples.media', 'page'])
                ->whereIn('page_id', $childIds)
                ->visible()
                ->get();

            $plans = $childPlans;
            $rollupPlanIds = $childPlans->pluck('id')->all();
        } elseif ($source === 'picked') {
            $ids = $blockData['pricing_plan_ids'] ?? [];
            $plans = $this->byIds(array_map('intval', (array) $ids));
        } elseif ($source === 'featured') {
            $plans = PricingPlan::query()
                ->with(['items', 'tiers', 'media', 'samples.media', 'page'])
                ->featured()
                ->visible()
                ->orderBy('id')
                ->get();
        } else {
            $tree = $this->tree($division);
            $groupId = $blockData['group_node_id'] ?? null;

            if ($groupId) {
                $group = $this->findGroupInTree($tree, (int) $groupId);
                $nodes = $group['children'] ?? [];
            } else {
                $nodes = $tree;
            }

            $plans = collect($this->flattenPlansFromTree($nodes));
        }

        $maxCount = $blockData['max_count'] ?? null;
        if (filled($maxCount)) {
            $plans = $plans->take((int) $maxCount);
        }

        return [
            'plans' => $plans,
            'rollup_plan_ids' => $rollupPlanIds,
        ];
    }

    /**
     * @param  array<string, mixed>  $blockData
     * @return Collection<int, PricingPlan>
     */
    public function resolveTablePlans(array $blockData, Division $division): Collection
    {
        $source = $blockData['source'] ?? 'inline';

        if ($source === 'inline') {
            return collect();
        }

        if ($source === 'picked') {
            $ids = $blockData['pricing_plan_ids'] ?? [];

            return $this->byIds(array_map('intval', (array) $ids));
        }

        if ($source === 'division_tree') {
            $tree = $this->tree($division);
            $groupId = $blockData['group_node_id'] ?? null;

            if ($groupId) {
                $group = $this->findGroupInTree($tree, (int) $groupId);

                return collect($this->flattenPlansFromTree($group['children'] ?? []));
            }

            return collect($this->flattenPlansFromTree($tree));
        }

        return collect();
    }

    /**
     * @return array{
     *   tier_plans: Collection<int, PricingPlan>,
     *   use_shared_matrix: bool,
     *   entries: list<array<string, mixed>>,
     *   is_empty: bool,
     * }
     */
    public function pageViewModel(Division $division): array
    {
        $tree = $this->tree($division);
        $tierPlans = collect($this->flattenPlansFromTree($tree))
            ->filter(fn (PricingPlan $plan): bool => $plan->display_style === PricingDisplayStyle::Tiers)
            ->values();

        $tierSignatures = $tierPlans->map(fn (PricingPlan $plan): string => $plan->tierPriceSignature())->unique()->values();
        $useSharedMatrix = $tierPlans->count() > 1 && $tierSignatures->count() === 1;

        $entries = [];
        if ($useSharedMatrix) {
            $entries[] = [
                'type' => 'shared_matrix',
                'plans' => $tierPlans,
            ];
        }

        foreach ($tree as $node) {
            $entry = $this->pageEntryFromNode($node, $useSharedMatrix);
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        return [
            'tier_plans' => $tierPlans,
            'use_shared_matrix' => $useSharedMatrix,
            'entries' => $entries,
            'is_empty' => $tree === [],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return list<PricingPlan>
     */
    public function flattenPlansFromTree(array $nodes): array
    {
        $out = [];

        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'plan' && ($node['plan'] ?? null) instanceof PricingPlan) {
                $out[] = $node['plan'];
            }

            foreach ($this->flattenPlansFromTree($node['children'] ?? []) as $childPlan) {
                $out[] = $childPlan;
            }
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     */
    public function findGroupInTree(array $nodes, int $groupId): ?array
    {
        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'group' && (int) ($node['id'] ?? 0) === $groupId) {
                return $node;
            }

            $found = $this->findGroupInTree($node['children'] ?? [], $groupId);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>|null
     */
    private function pageEntryFromNode(array $node, bool $useSharedMatrix): ?array
    {
        if (($node['type'] ?? null) === 'group') {
            $children = [];
            foreach ($node['children'] ?? [] as $child) {
                $childEntry = $this->pagePlanChildEntry($child, $useSharedMatrix);
                if ($childEntry !== null) {
                    $children[] = $childEntry;
                }
            }

            if ($children === [] && (($node['samples'] ?? collect())->isEmpty())) {
                return null;
            }

            return [
                'type' => 'group',
                'title' => $node['title'] ?? null,
                'starts_from' => $node['starts_from'] ?? null,
                'samples' => $node['samples'] ?? collect(),
                'children' => $children,
            ];
        }

        if (($node['type'] ?? null) === 'plan' && ($node['plan'] ?? null) instanceof PricingPlan) {
            $child = $this->pagePlanChildEntry($node, $useSharedMatrix);

            return $child !== null ? $child : null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>|null
     */
    private function pagePlanChildEntry(array $node, bool $useSharedMatrix): ?array
    {
        if (($node['type'] ?? null) !== 'plan' || ! ($node['plan'] ?? null) instanceof PricingPlan) {
            return null;
        }

        /** @var PricingPlan $plan */
        $plan = $node['plan'];

        if ($plan->display_style === PricingDisplayStyle::Tiers) {
            if ($useSharedMatrix) {
                return ['type' => 'tier_summary', 'plan' => $plan];
            }

            return ['type' => 'tier', 'plan' => $plan];
        }

        return ['type' => 'list', 'plan' => $plan];
    }

    /**
     * Cache-safe tree: plan models replaced with plan_id + starts_from snapshot.
     *
     * @param  Collection<int, PricingNode>  $nodes
     * @return list<array<string, mixed>>
     */
    private function buildTreeSkeleton(Collection $nodes): array
    {
        $byParent = $nodes->groupBy(fn (PricingNode $node) => $node->parent_id ?? 0);

        $build = function ($parentId) use (&$build, $byParent): array {
            return $byParent->get($parentId, collect())
                ->filter(function (PricingNode $node): bool {
                    if ($node->type === PricingNodeType::Plan) {
                        $plan = $node->plan;

                        return $plan !== null
                            && $plan->is_active
                            && $plan->page?->status === PageStatus::Published;
                    }

                    return true;
                })
                ->map(function (PricingNode $node) use (&$build): array {
                    $children = $build($node->id);

                    if ($node->type === PricingNodeType::Group) {
                        $childPrices = collect($children)
                            ->pluck('starts_from')
                            ->filter()
                            ->map(fn (string $price): float => (float) $price);

                        return [
                            'id' => $node->id,
                            'type' => $node->type->value,
                            'title' => $node->title,
                            'plan_id' => null,
                            'starts_from' => $childPrices->isEmpty()
                                ? null
                                : number_format($childPrices->min(), 2, '.', ''),
                            'children' => $children,
                        ];
                    }

                    return [
                        'id' => $node->id,
                        'type' => $node->type->value,
                        'title' => $node->plan?->title(),
                        'plan_id' => $node->plan_id,
                        'starts_from' => $node->plan?->startsFrom(),
                        'children' => [],
                    ];
                })
                ->values()
                ->all();
        };

        return $build(0);
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array<string, mixed>>
     */
    private function hydrateTree(array $nodes): array
    {
        $planIds = $this->collectPlanIds($nodes);
        $plans = $planIds === []
            ? collect()
            : PricingPlan::query()
                ->with(['items', 'tiers', 'media', 'samples.media', 'page.division'])
                ->whereIn('id', $planIds)
                ->get()
                ->keyBy('id');

        $groupIds = $this->collectGroupIds($nodes);
        $groupSamples = $groupIds === []
            ? collect()
            : PricingSample::query()
                ->with('media')
                ->whereIn('pricing_node_id', $groupIds)
                ->orderBy('sort_order')
                ->get()
                ->groupBy('pricing_node_id');

        $hydrate = function (array $nodes) use (&$hydrate, $plans, $groupSamples): array {
            $result = [];

            foreach ($nodes as $node) {
                if (($node['type'] ?? null) === 'plan') {
                    $plan = $plans->get($node['plan_id'] ?? null);

                    if ($plan === null || ! $plan->is_active || $plan->page?->status !== PageStatus::Published) {
                        continue;
                    }

                    $result[] = [
                        'id' => $node['id'],
                        'type' => 'plan',
                        'title' => $plan->title(),
                        'plan' => $plan,
                        'starts_from' => $plan->startsFrom(),
                        'children' => [],
                    ];

                    continue;
                }

                $children = $hydrate($node['children'] ?? []);

                $result[] = [
                    'id' => $node['id'],
                    'type' => 'group',
                    'title' => $node['title'] ?? null,
                    'plan' => null,
                    'starts_from' => $node['starts_from'] ?? null,
                    'samples' => $groupSamples->get($node['id'] ?? null, collect())->values(),
                    'children' => $children,
                ];
            }

            return $result;
        };

        return $hydrate($nodes);
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return list<int>
     */
    private function collectGroupIds(array $nodes): array
    {
        $ids = [];

        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'group' && filled($node['id'] ?? null)) {
                $ids[] = (int) $node['id'];
            }

            foreach ($this->collectGroupIds($node['children'] ?? []) as $childId) {
                $ids[] = $childId;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return list<int>
     */
    private function collectPlanIds(array $nodes): array
    {
        $ids = [];

        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'plan' && filled($node['plan_id'] ?? null)) {
                $ids[] = (int) $node['plan_id'];
            }

            foreach ($this->collectPlanIds($node['children'] ?? []) as $childId) {
                $ids[] = $childId;
            }
        }

        return array_values(array_unique($ids));
    }

    private function treeCacheKey(int $divisionId): string
    {
        return "pricing.tree.{$divisionId}";
    }

    private function pageCacheKey(int $pageId): string
    {
        return "pricing.page.{$pageId}";
    }
}
