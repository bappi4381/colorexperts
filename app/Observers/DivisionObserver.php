<?php

namespace App\Observers;

use App\Models\Division;
use App\Services\MenuService;

class DivisionObserver
{
    public function __construct(private MenuService $menus) {}

    public function saved(Division $division): void
    {
        $this->menus->forgetAll();
    }

    public function deleted(Division $division): void
    {
        $this->menus->forgetAll();
    }
}
