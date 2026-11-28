<?php

namespace App\Support;

use App\Models\Division;
use App\Models\Page;

class CurrentDivision
{
    public static function fromRoutePrefix(?string $prefix): Division
    {
        if (blank($prefix)) {
            return Division::image() ?? Division::query()->orderBy('sort_order')->firstOrFail();
        }

        $division = Division::query()
            ->where(function ($query) use ($prefix): void {
                $query->where('url_prefix', $prefix)
                    ->orWhere('slug', $prefix);
            })
            ->first();

        return $division ?? Division::image() ?? Division::query()->orderBy('sort_order')->firstOrFail();
    }

    public static function fromPage(Page $page): Division
    {
        if ($page->relationLoaded('division') && $page->division) {
            return $page->division;
        }

        if ($page->division_id) {
            return Division::query()->findOrFail($page->division_id);
        }

        return Division::image() ?? Division::query()->orderBy('sort_order')->firstOrFail();
    }
}
