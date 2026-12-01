<?php

namespace App\Filament\Resources\PricingNodeResource\Pages;

use App\Enums\PricingNodeType;
use App\Filament\Pages\PricingBuilder;
use App\Filament\Resources\PricingNodeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditPricingNode extends EditRecord
{
    protected static string $resource = PricingNodeResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Group before / after samples';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('backToBuilder')
                ->label('Back to pricing builder')
                ->url(fn (): string => PricingBuilder::getUrl([
                    'division' => $this->record->division_id,
                ])),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        abort_unless($this->record->type === PricingNodeType::Group, 404);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return PricingBuilder::getUrl([
            'division' => $this->record->division_id,
        ]);
    }
}
