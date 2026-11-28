<?php

namespace App\Policies;

use App\Models\Testimonial;
use App\Models\User;
use App\Policies\Concerns\HandlesDivisionScopedAccess;

class TestimonialPolicy
{
    use HandlesDivisionScopedAccess;

    public function view(User $user, Testimonial $testimonial): bool
    {
        return $this->canAccessDivisionScoped($user, $testimonial);
    }

    public function update(User $user, Testimonial $testimonial): bool
    {
        return $this->canAccessDivisionScoped($user, $testimonial);
    }

    public function delete(User $user, Testimonial $testimonial): bool
    {
        return $this->canAccessDivisionScoped($user, $testimonial);
    }

    public function restore(User $user, Testimonial $testimonial): bool
    {
        return $this->canAccessDivisionScoped($user, $testimonial);
    }
}
