<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;

class SettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, Setting $setting): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Setting $setting): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Setting $setting): bool
    {
        return $this->manage($user);
    }

    public function manage(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Editor']);
    }
}
