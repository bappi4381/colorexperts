<?php

namespace App\Filament\Resources\PricingPlanResource\Pages;

use App\Filament\Resources\PricingPlanResource;
use App\Models\Page;
use Filament\Resources\Pages\CreateRecord;

class CreatePricingPlan extends CreateRecord
{
    protected static string $resource = PricingPlanResource::class;

    public function mount(): void
    {
        parent::mount();

        $pageId = request()->integer('page_id');

        if ($pageId > 0) {
            $page = Page::query()->find($pageId);

            if ($page !== null) {
                $this->form->fill([
                    'page_id' => $page->id,
                    'division_id' => $page->division_id,
                ]);
            }
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['division_id'] ?? null) && filled($data['page_id'] ?? null)) {
            $data['division_id'] = Page::query()->whereKey($data['page_id'])->value('division_id');
        }

        return $data;
    }
}
