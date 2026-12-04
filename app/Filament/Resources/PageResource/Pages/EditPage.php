<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\Enums\PageStatus;
use App\Filament\Resources\PageResource;
use App\Models\Page;
use App\Support\EnsuresServicePricingPlan;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use EnsuresServicePricingPlan;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('saveDraft')
                ->label('Save draft')
                ->color('gray')
                ->action(function (): void {
                    $state = $this->form->getState();
                    $state['status'] = PageStatus::Draft->value;
                    $this->form->fill($state);
                    $this->save();
                }),
            Actions\Action::make('publish')
                ->label('Publish')
                ->color('success')
                ->action(function (): void {
                    $state = $this->form->getState();
                    $state['status'] = PageStatus::Published->value;
                    $state['published_at'] = $state['published_at'] ?? now();
                    $this->form->fill($state);
                    $this->save();

                    Notification::make()
                        ->title('Page published')
                        ->success()
                        ->send();
                }),
            Actions\Action::make('preview')
                ->label('Preview')
                ->icon('heroicon-o-eye')
                ->url(fn (): string => PageResource::previewUrl($this->getRecord()))
                ->openUrlInNewTab(),
            Actions\Action::make('viewOnSite')
                ->label('View on site')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn (): string => url($this->getRecord()->loadMissing('division')->publicUrl()))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->getRecord()->status === PageStatus::Published),
            Actions\DeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === PageStatus::Published->value && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function afterSave(): void
    {
        $this->ensureServicePricingPlan($this->getRecord());
    }

    public function getRecord(): Page
    {
        /** @var Page $record */
        $record = parent::getRecord();

        return $record;
    }
}
