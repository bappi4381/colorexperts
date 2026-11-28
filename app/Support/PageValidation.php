<?php

namespace App\Support;

use App\Models\Page;
use App\Rules\NoCircularPageParent;
use App\Rules\NotReservedSlug;
use App\Rules\ParentSameDivision;
use App\Rules\UniqueHomePerDivision;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class PageValidation
{
    /**
     * @return list<string|Unique|NotReservedSlug|Closure>
     */
    public static function slugRules(?Page $record = null): array
    {
        $unique = Rule::unique('pages', 'slug');

        if ($record) {
            $unique->ignore($record->id);
        }

        return [
            'required',
            'string',
            'max:255',
            'alpha_dash',
            $unique,
            new NotReservedSlug,
        ];
    }

    /**
     * @return list<string|ParentSameDivision|NoCircularPageParent|Closure>
     */
    public static function parentRules(?Page $record = null, mixed $divisionId = null): array
    {
        return [
            'nullable',
            'integer',
            'exists:pages,id',
            new ParentSameDivision($divisionId, $record?->id),
            new NoCircularPageParent($record?->id),
        ];
    }

    /**
     * @return list<string|UniqueHomePerDivision>
     */
    public static function isHomeRules(?Page $record = null, mixed $divisionId = null): array
    {
        return [
            'boolean',
            new UniqueHomePerDivision($divisionId, $record?->id),
        ];
    }
}
