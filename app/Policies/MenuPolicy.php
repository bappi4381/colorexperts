<?php

namespace App\Policies;

use App\Models\Menu;
use App\Models\User;

class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function view(User $user, Menu $menu): bool
    {
        return $this->canAccessMenu($user, $menu);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Menu $menu): bool
    {
        return $this->canAccessMenu($user, $menu);
    }

    public function delete(User $user, Menu $menu): bool
    {
        return false;
    }

    public function restore(User $user, Menu $menu): bool
    {
        return false;
    }

    public function forceDelete(User $user, Menu $menu): bool
    {
        return false;
    }

    private function canAccessMenu(User $user, Menu $menu): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if (! $user->hasRole('Editor')) {
            return false;
        }

        if ($menu->division_id === null) {
            return true;
        }

        return $user->canAccessDivision($menu->division_id);
    }
}
