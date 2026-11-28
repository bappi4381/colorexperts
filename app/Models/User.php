<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function divisions(): BelongsToMany
    {
        return $this->belongsToMany(Division::class, 'user_divisions');
    }

    public function canAccessDivision(Division|int $division): bool
    {
        if ($this->hasRole('Super Admin')) {
            return true;
        }

        $divisionId = $division instanceof Division ? $division->id : $division;

        if ($this->relationLoaded('divisions')) {
            return $this->divisions->contains('id', $divisionId);
        }

        return $this->divisions()->where('divisions.id', $divisionId)->exists();
    }

    /**
     * @return list<int>
     */
    public function accessibleDivisionIds(): array
    {
        if ($this->hasRole('Super Admin')) {
            return Division::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        return $this->divisions()->pluck('divisions.id')->map(fn ($id): int => (int) $id)->all();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyRole(['Super Admin', 'Editor']);
    }
}
