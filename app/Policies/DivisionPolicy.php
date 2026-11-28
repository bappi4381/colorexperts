<?php

namespace App\Policies;

use App\Models\Division;
use App\Models\User;

class DivisionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Division $division): bool
    {
        return $user->canAccessDivision($division);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Division $division): bool
    {
        return $user->canAccessDivision($division);
    }

    public function delete(User $user, Division $division): bool
    {
        return false;
    }
}
