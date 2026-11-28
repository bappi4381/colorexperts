<?php

namespace App\Filament\Widgets;

use App\Enums\PageStatus;
use App\Models\Division;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\DivisionContext;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 2;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $context = app(DivisionContext::class);
        $divisions = Division::query()->orderBy('sort_order')->get();

        if (is_int($context->current())) {
            $divisions = $divisions->where('id', $context->current())->values();
        }

        $stats = [];

        foreach ($divisions as $division) {
            $published = Page::query()
                ->where('division_id', $division->id)
                ->where('status', PageStatus::Published)
                ->count();

            $drafts = Page::query()
                ->where('division_id', $division->id)
                ->where('status', PageStatus::Draft)
                ->count();

            $menuItems = MenuItem::query()
                ->whereHas('menu', fn ($query) => $query->where('division_id', $division->id))
                ->count();

            $stats[] = Stat::make($division->name, "{$published} published")
                ->description("{$drafts} drafts · {$menuItems} menu items")
                ->color('primary')
                ->chart([$drafts, $published, $menuItems]);
        }

        if ($context->current() === DivisionContext::SHARED || $context->current() === DivisionContext::ALL) {
            $sharedPublished = Page::query()
                ->whereNull('division_id')
                ->where('status', PageStatus::Published)
                ->count();

            $sharedDrafts = Page::query()
                ->whereNull('division_id')
                ->where('status', PageStatus::Draft)
                ->count();

            $sharedMenuItems = MenuItem::query()
                ->whereHas('menu', fn ($query) => $query->whereNull('division_id'))
                ->count();

            if ($context->current() === DivisionContext::SHARED || $sharedPublished + $sharedDrafts + $sharedMenuItems > 0) {
                $stats[] = Stat::make('Shared', "{$sharedPublished} published")
                    ->description("{$sharedDrafts} drafts · {$sharedMenuItems} menu items")
                    ->color('gray');
            }
        }

        return $stats;
    }
}
