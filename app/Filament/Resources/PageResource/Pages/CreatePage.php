<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\PageResource;
use App\Models\Page;
use App\Support\EnsuresServicePricingPlan;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    use EnsuresServicePricingPlan;

    protected static string $resource = PageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['status'] ?? null) === PageStatus::Published->value && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Page $record */
        $record = $this->getRecord();
        $this->ensureServicePricingPlan($record);
    }
}
