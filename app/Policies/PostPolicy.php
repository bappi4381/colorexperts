<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class PostPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, Post $post): bool
    {
        return $this->canAccessDivisionScoped($user, $post);
    }

    public function update(User $user, Post $post): bool
    {
        return $this->canAccessDivisionScoped($user, $post);
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->canAccessDivisionScoped($user, $post);
    }

    public function restore(User $user, Post $post): bool
    {
        return $this->canAccessDivisionScoped($user, $post);
    }
}
