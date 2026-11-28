<?php

namespace App\Filament\Resources\MenuResource\Pages;

use App\Filament\Pages\MenuBuilder;
use App\Filament\Resources\MenuResource;
use App\Services\DivisionContext;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageMenus extends ManageRecords
{
    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('openBuilder')
                ->label('Open builder')
                ->icon('heroicon-o-wrench-screwdriver')
                ->url(function (): string {
                    $context = app(DivisionContext::class)->current();
                    $division = is_int($context) ? $context : 'shared';

                    return MenuBuilder::getUrl([
                        'division' => $division,
                        'location' => 'main',
                    ]);
                }),
        ];
    }
}
