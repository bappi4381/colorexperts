<?php

namespace App\Policies;

use App\Models\PostCategory;
use App\Models\User;

class PostCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function view(User $user, PostCategory $postCategory): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function update(User $user, PostCategory $postCategory): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function delete(User $user, PostCategory $postCategory): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function restore(User $user, PostCategory $postCategory): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function forceDelete(User $user, PostCategory $postCategory): bool
    {
        return $user->hasRole('Super Admin');
    }
}
