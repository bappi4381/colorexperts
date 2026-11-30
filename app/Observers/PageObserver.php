<?php

namespace App\Observers;

use App\Models\Page;
use App\Services\MenuService;
use App\Services\PricingService;

class PageObserver
{
    public function __construct(
        private MenuService $menus,
        private PricingService $pricing,
    ) {}

    public function saved(Page $page): void
    {
        $this->menus->forgetAll();
        $this->pricing->forget($page->division_id, $page->id);
    }

    public function deleted(Page $page): void
    {
        $this->menus->forgetAll();
        $this->pricing->forget($page->division_id, $page->id);
    }

    public function restored(Page $page): void
    {
        $this->menus->forgetAll();
        $this->pricing->forget($page->division_id, $page->id);
    }

    public function forceDeleted(Page $page): void
    {
        $this->menus->forgetAll();
        $this->pricing->forget($page->division_id, $page->id);
    }
}
