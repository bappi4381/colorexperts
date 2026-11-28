<?php

namespace App\Observers;

use App\Models\MenuItem;
use App\Services\MenuService;

class MenuItemObserver
{
    public function __construct(private MenuService $menus) {}

    public function saved(MenuItem $menuItem): void
    {
        $this->menus->forgetAll();
    }

    public function deleted(MenuItem $menuItem): void
    {
        $this->menus->forgetAll();
    }
}
