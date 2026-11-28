<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class ClientPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, Client $client): bool
    {
        return $this->canAccessDivisionScoped($user, $client);
    }

    public function update(User $user, Client $client): bool
    {
        return $this->canAccessDivisionScoped($user, $client);
    }

    public function delete(User $user, Client $client): bool
    {
        return $this->canAccessDivisionScoped($user, $client);
    }

    public function restore(User $user, Client $client): bool
    {
        return $this->canAccessDivisionScoped($user, $client);
    }
}
