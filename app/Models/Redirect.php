<?php

namespace App\Models;

use App\Support\PathCanonical;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'from_path',
        'to_path',
        'status',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Redirect>  $query
     * @return Builder<Redirect>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function findActiveForPath(string $path): ?self
    {
        $from = PathCanonical::normalizeKey($path);

        if ($from === '') {
            return null;
        }

        return static::query()
            ->active()
            ->where('from_path', $from)
            ->first();
    }

    public function destinationKey(): string
    {
        return PathCanonical::normalizeKey($this->to_path);
    }

    public function wouldLoop(): bool
    {
        return PathCanonical::normalizeKey($this->from_path) === $this->destinationKey();
    }
}
