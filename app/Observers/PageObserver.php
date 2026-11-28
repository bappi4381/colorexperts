<?php

namespace App\Observers;

use App\Models\Page;
use App\Services\MenuService;

class PageObserver
{
    public function __construct(private MenuService $menus) {}

    public function saved(Page $page): void
    {
        $this->menus->forgetAll();
    }

    public function deleted(Page $page): void
    {
        $this->menus->forgetAll();
    }

    public function restored(Page $page): void
    {
        $this->menus->forgetAll();
    }

    public function forceDeleted(Page $page): void
    {
        $this->menus->forgetAll();
    }
}
