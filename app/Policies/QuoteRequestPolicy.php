<?php

namespace App\Policies;

use App\Models\QuoteRequest;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class QuoteRequestPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, QuoteRequest $quoteRequest): bool
    {
        return $this->canAccessDivisionScoped($user, $quoteRequest);
    }

    public function update(User $user, QuoteRequest $quoteRequest): bool
    {
        return $this->canAccessDivisionScoped($user, $quoteRequest);
    }

    public function delete(User $user, QuoteRequest $quoteRequest): bool
    {
        return $this->canAccessDivisionScoped($user, $quoteRequest);
    }

    public function restore(User $user, QuoteRequest $quoteRequest): bool
    {
        return $this->canAccessDivisionScoped($user, $quoteRequest);
    }

    public function create(User $user): bool
    {
        return false;
    }
}
