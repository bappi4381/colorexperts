<?php

namespace App\Filament\Concerns;

use App\Services\DivisionContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasDivisionContext
{
    protected function divisionContext(): DivisionContext
    {
        return app(DivisionContext::class);
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    protected function applyDivisionContext(Builder $query): Builder
    {
        return $this->divisionContext()->applyToQuery($query);
    }
}
