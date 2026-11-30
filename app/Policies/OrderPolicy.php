<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class OrderPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, Order $order): bool
    {
        return $this->canAccessDivisionScoped($user, $order);
    }

    public function update(User $user, Order $order): bool
    {
        return $this->canAccessDivisionScoped($user, $order);
    }

    public function delete(User $user, Order $order): bool
    {
        return $this->canAccessDivisionScoped($user, $order);
    }

    public function restore(User $user, Order $order): bool
    {
        return $this->canAccessDivisionScoped($user, $order);
    }
}
