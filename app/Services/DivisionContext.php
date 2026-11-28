<?php

namespace App\Services;

use App\Models\Division;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

class DivisionContext
{
    public const SESSION_KEY = 'admin_division_context';

    public const ALL = 'all';

    public const SHARED = 'shared';

    public function current(): string|int
    {
        $value = Session::get(self::SESSION_KEY, self::ALL);

        if ($value === self::ALL || $value === self::SHARED) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        return self::ALL;
    }

    public function set(string|int $value): void
    {
        if ($value === self::ALL || $value === self::SHARED) {
            Session::put(self::SESSION_KEY, $value);

            return;
        }

        $divisionId = (int) $value;

        if (Division::query()->whereKey($divisionId)->exists()) {
            Session::put(self::SESSION_KEY, $divisionId);

            return;
        }

        Session::put(self::SESSION_KEY, self::ALL);
    }

    public function currentDivision(): ?Division
    {
        $current = $this->current();

        if (! is_int($current)) {
            return null;
        }

        return Division::query()->find($current);
    }

    public function label(): string
    {
        $current = $this->current();

        return match (true) {
            $current === self::ALL => 'All divisions',
            $current === self::SHARED => 'Shared',
            default => $this->currentDivision()?->name ?? 'All divisions',
        };
    }

    public function accentColor(): string
    {
        $current = $this->current();

        return match (true) {
            $current === self::ALL => '#E11D48',
            $current === self::SHARED => '#64748B',
            default => $this->currentDivision()?->accent_color ?? '#E11D48',
        };
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function applyToQuery(Builder $query): Builder
    {
        $current = $this->current();

        if ($current === self::ALL) {
            return $query;
        }

        if ($current === self::SHARED) {
            return $query->whereNull('division_id');
        }

        return $query->where('division_id', $current);
    }

    /**
     * @return list<array{value: string|int, label: string, accent: string}>
     */
    public function options(): array
    {
        $options = [
            [
                'value' => self::ALL,
                'label' => 'All',
                'accent' => '#E11D48',
            ],
        ];

        foreach (Division::query()->orderBy('sort_order')->get() as $division) {
            $options[] = [
                'value' => $division->id,
                'label' => $division->name,
                'accent' => $division->accent_color,
            ];
        }

        $options[] = [
            'value' => self::SHARED,
            'label' => 'Shared',
            'accent' => '#64748B',
        ];

        return $options;
    }
}
