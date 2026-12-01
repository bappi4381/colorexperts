<?php

namespace App\Services;

use App\Enums\PageStatus;
use App\Enums\PricingNodeType;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingNode;
use App\Models\PricingPlan;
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
            ->with(['items', 'tiers', 'media', 'page.division'])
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
                    ->with(['plan.items', 'plan.tiers', 'plan.page'])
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
            ->with(['items', 'tiers', 'media', 'page.division'])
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
                ->with(['items', 'tiers', 'media', 'page.division'])
                ->whereIn('id', $planIds)
                ->get()
                ->keyBy('id');

        $hydrate = function (array $nodes) use (&$hydrate, $plans): array {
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
