<?php

namespace App\Filament\Resources\PricingPlanResource\Pages;

use App\Filament\Pages\PricingBuilder;
use App\Filament\Resources\PricingPlanResource;
use App\Models\Division;
use App\Services\DivisionContext;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPricingPlans extends ListRecords
{
    protected static string $resource = PricingPlanResource::class;

    public function mount(): void
    {
        $context = app(DivisionContext::class)->current();
        $division = is_int($context) ? $context : (Division::image()?->id);

        $this->redirect(PricingBuilder::getUrl(['division' => $division]), navigate: true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('openBuilder')
                ->label('Open builder')
                ->icon('heroicon-o-wrench-screwdriver')
                ->url(function (): string {
                    $context = app(DivisionContext::class)->current();
                    $division = is_int($context) ? $context : (Division::image()?->id);

                    return PricingBuilder::getUrl(['division' => $division]);
                }),
        ];
    }
}
