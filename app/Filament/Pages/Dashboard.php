<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\QuickActions;
use App\Filament\Widgets\RecentEdits;
use App\Filament\Widgets\SetupChecklist;
use App\Filament\Widgets\StatsOverview;
use App\Services\DivisionContext;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = -1;

    public function getTitle(): string|Htmlable
    {
        $name = auth()->user()?->name ?? 'there';
        $context = app(DivisionContext::class)->label();

        return "Hello, {$name} — {$context}";
    }

    public function getHeading(): string|Htmlable
    {
        return $this->getTitle();
    }

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            QuickActions::class,
            StatsOverview::class,
            RecentEdits::class,
            SetupChecklist::class,
        ];
    }

    /**
     * @return int | string | array<string, int | string | null>
     */
    public function getColumns(): int|string|array
    {
        return 2;
    }
}
