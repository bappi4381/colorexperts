<?php

namespace App\Policies;

use App\Models\PortfolioItem;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class PortfolioItemPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, PortfolioItem $portfolioItem): bool
    {
        return $this->canAccessDivisionScoped($user, $portfolioItem);
    }

    public function update(User $user, PortfolioItem $portfolioItem): bool
    {
        return $this->canAccessDivisionScoped($user, $portfolioItem);
    }

    public function delete(User $user, PortfolioItem $portfolioItem): bool
    {
        return $this->canAccessDivisionScoped($user, $portfolioItem);
    }

    public function restore(User $user, PortfolioItem $portfolioItem): bool
    {
        return $this->canAccessDivisionScoped($user, $portfolioItem);
    }
}
