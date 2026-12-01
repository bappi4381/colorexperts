<?php

namespace App\Observers;

use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Services\MenuService;
use App\Services\PricingService;

class PricingNodeObserver
{
    public function __construct(
        private PricingService $pricing,
        private MenuService $menus,
    ) {}

    public function saved(PricingNode $pricingNode): void
    {
        $this->forgetForNode($pricingNode);
    }

    public function deleted(PricingNode $pricingNode): void
    {
        $this->forgetForNode($pricingNode);
    }

    private function forgetForNode(PricingNode $pricingNode): void
    {
        $pageId = null;

        if ($pricingNode->plan_id !== null) {
            $pageId = (int) PricingPlan::query()->whereKey($pricingNode->plan_id)->value('page_id');
        }

        $this->pricing->forget($pricingNode->division_id, $pageId ?: null);
        $this->menus->forgetAll();
    }
}
