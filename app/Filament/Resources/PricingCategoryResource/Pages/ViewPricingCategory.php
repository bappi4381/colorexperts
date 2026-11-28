<?php

namespace App\Filament\Resources\PricingCategoryResource\Pages;

use App\Filament\Resources\PricingCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewPricingCategory extends ViewRecord
{
    protected static string $resource = PricingCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
