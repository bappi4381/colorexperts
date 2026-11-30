<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class ContactMessagePolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, ContactMessage $contactMessage): bool
    {
        return $this->canAccessDivisionScoped($user, $contactMessage);
    }

    public function update(User $user, ContactMessage $contactMessage): bool
    {
        return $this->canAccessDivisionScoped($user, $contactMessage);
    }

    public function delete(User $user, ContactMessage $contactMessage): bool
    {
        return $this->canAccessDivisionScoped($user, $contactMessage);
    }

    public function restore(User $user, ContactMessage $contactMessage): bool
    {
        return $this->canAccessDivisionScoped($user, $contactMessage);
    }

    public function create(User $user): bool
    {
        return false;
    }
}
