<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class PaymentPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, Payment $payment): bool
    {
        $payment->loadMissing('order');

        return $this->canAccessDivisionScoped($user, $payment->order);
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function restore(User $user, Payment $payment): bool
    {
        return $user->hasRole('Super Admin');
    }

    public function create(User $user): bool
    {
        return false;
    }
}
