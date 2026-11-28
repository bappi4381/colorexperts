<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function view(User $user, Page $page): bool
    {
        return $this->canAccessPage($user, $page);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function update(User $user, Page $page): bool
    {
        return $this->canAccessPage($user, $page);
    }

    public function delete(User $user, Page $page): bool
    {
        return $this->canAccessPage($user, $page);
    }

    public function restore(User $user, Page $page): bool
    {
        return $this->canAccessPage($user, $page);
    }

    public function forceDelete(User $user, Page $page): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function replicate(User $user, Page $page): bool
    {
        return $this->canAccessPage($user, $page);
    }

    private function canAccessPage(User $user, Page $page): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if (! $user->hasRole('Editor')) {
            return false;
        }

        if ($page->division_id === null) {
            return true;
        }

        return $user->canAccessDivision($page->division_id);
    }
}
