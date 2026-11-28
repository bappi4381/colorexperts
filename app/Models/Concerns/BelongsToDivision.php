<?php

namespace App\Models\Concerns;

use App\Models\Division;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToDivision
{
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForDivision(Builder $query, Division|int|null $division): Builder
    {
        $divisionId = $division instanceof Division ? $division->id : $division;

        return $query->where('division_id', $divisionId);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForDivisionOrShared(Builder $query, Division|int $division): Builder
    {
        $divisionId = $division instanceof Division ? $division->id : $division;

        return $query->where(function (Builder $builder) use ($divisionId): void {
            $builder->where('division_id', $divisionId)
                ->orWhereNull('division_id');
        });
    }
}
