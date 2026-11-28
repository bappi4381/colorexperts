<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait HandlesDivisionScopedAccess
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $user->hasRole('Super Admin');
    }

    protected function canAccessDivisionScoped(User $user, Model $model): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if (! $user->hasRole('Editor')) {
            return false;
        }

        $divisionId = $model->getAttribute('division_id');

        if ($divisionId === null) {
            return true;
        }

        return $user->canAccessDivision((int) $divisionId);
    }
}
