<?php

namespace App\Observers;

use App\Models\Menu;
use App\Services\MenuService;

class MenuObserver
{
    public function __construct(private MenuService $menus) {}

    public function saved(Menu $menu): void
    {
        $this->menus->forgetAll();
    }

    public function deleted(Menu $menu): void
    {
        $this->menus->forgetAll();
    }
}
