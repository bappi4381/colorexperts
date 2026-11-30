<?php

namespace App\Filament\Resources\PricingPlanResource\Pages;

use App\Enums\PageStatus;
use App\Filament\Pages\PricingBuilder;
use App\Filament\Resources\PricingPlanResource;
use App\Models\Division;
use App\Models\Page;
use App\Services\DivisionContext;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditPricingPlan extends EditRecord
{
    protected static string $resource = PricingPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('openBuilder')
                ->label('Pricing builder')
                ->icon('heroicon-o-wrench-screwdriver')
                ->url(function (): string {
                    $context = app(DivisionContext::class)->current();
                    $division = is_int($context)
                        ? $context
                        : ($this->record->division_id ?? Division::image()?->id);

                    return PricingBuilder::getUrl(['division' => $division]);
                }),
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (blank($data['division_id'] ?? null) && filled($data['page_id'] ?? null)) {
            $data['division_id'] = Page::query()->whereKey($data['page_id'])->value('division_id');
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        $state = $this->form->getState();
        $items = $state['items'] ?? $this->record->items()->get()->all();

        if (($state['is_active'] ?? false) && count($items) < 1) {
            Notification::make()
                ->title('Add at least one pricing item before activating')
                ->danger()
                ->send();

            throw ValidationException::withMessages([
                'is_active' => 'A plan needs at least one item before it can be active.',
            ]);
        }

        $pageId = $state['page_id'] ?? $this->record->page_id;
        $page = Page::query()->find($pageId);

        if (($state['is_active'] ?? false) && $page?->status !== PageStatus::Published) {
            Notification::make()
                ->title('Publish the linked page before activating this plan')
                ->danger()
                ->send();

            throw ValidationException::withMessages([
                'is_active' => 'The linked page must be published to activate this plan.',
            ]);
        }
    }
}
