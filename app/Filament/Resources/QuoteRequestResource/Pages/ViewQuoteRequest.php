<?php

namespace App\Filament\Resources\QuoteRequestResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Filament\Resources\QuoteRequestResource;
use App\Services\OrderPaymentService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewQuoteRequest extends ViewRecord
{
    protected static string $resource = QuoteRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('createInvoice')
                ->label('Create quote/invoice')
                ->icon('heroicon-o-banknotes')
                ->visible(fn (): bool => $this->record->orders()->doesntExist())
                ->form([
                    Forms\Components\TextInput::make('amount')
                        ->label('Invoice amount')
                        ->numeric()
                        ->required()
                        ->minValue(0.01)
                        ->step(0.01),
                    Forms\Components\TextInput::make('currency')
                        ->required()
                        ->maxLength(3)
                        ->default('USD'),
                ])
                ->action(function (array $data, OrderPaymentService $payments): void {
                    $result = $payments->createInvoiceFromQuote(
                        quoteRequest: $this->record,
                        amount: (string) $data['amount'],
                        currency: (string) ($data['currency'] ?? 'USD'),
                    );

                    Notification::make()
                        ->title('Invoice created')
                        ->body('Job ID '.$result['job_id'])
                        ->success()
                        ->send();

                    $this->redirect(OrderResource::getUrl('view', ['record' => $result['order']]));
                }),
            Actions\EditAction::make()->label('Update status'),
        ];
    }
}
