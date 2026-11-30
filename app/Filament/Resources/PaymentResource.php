<?php

namespace App\Filament\Resources;

use App\Enums\PaymentStatus;
use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use App\Models\User;
use App\Services\DivisionContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Payments';

    protected static ?string $modelLabel = 'Payment';

    protected static ?string $pluralModelLabel = 'Payments';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'paypal_order_id';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('status')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(
                        fn (PaymentStatus $status): array => [$status->value => $status->getLabel()]
                    )->all())
                    ->required()
                    ->helperText('Use this for manual refund/failed status after PayPal dashboard changes.'),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Payment')
                    ->schema([
                        Infolists\Components\TextEntry::make('order.job_id')->label('Job ID'),
                        Infolists\Components\TextEntry::make('order.division.name')->label('Division'),
                        Infolists\Components\TextEntry::make('status')->badge(),
                        Infolists\Components\TextEntry::make('amount')
                            ->money(fn (Payment $record): string => $record->currency),
                        Infolists\Components\TextEntry::make('paypal_order_id')->label('PayPal order ID')->copyable(),
                        Infolists\Components\TextEntry::make('paypal_capture_id')->label('Capture ID')->placeholder('—')->copyable(),
                        Infolists\Components\TextEntry::make('paid_at')->dateTime()->placeholder('—'),
                        Infolists\Components\TextEntry::make('created_at')->dateTime(),
                    ])
                    ->columns(2),
                Infolists\Components\Section::make('Payload')
                    ->schema([
                        Infolists\Components\TextEntry::make('payload')
                            ->label('')
                            ->formatStateUsing(function ($state): string {
                                if (! is_array($state) || $state === []) {
                                    return '—';
                                }

                                return (string) json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                            })
                            ->markdown()
                            ->columnSpanFull(),
                    ])
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order.job_id')
                    ->label('Job ID')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('order.division.name')
                    ->label('Division')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->money(fn (Payment $record): string => $record->currency)
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('paypal_order_id')
                    ->label('PayPal order')
                    ->toggleable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('paypal_capture_id')
                    ->label('Capture')
                    ->toggleable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('paid_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(
                        fn (PaymentStatus $status): array => [$status->value => $status->getLabel()]
                    )->all()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->label('Update status'),
            ])
            ->bulkActions([])
            ->emptyStateHeading('No payments yet');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'view' => Pages\ViewPayment::route('/{record}'),
            'edit' => Pages\EditPayment::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @return Builder<Payment>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['order.division']);

        $current = app(DivisionContext::class)->current();

        if (is_int($current)) {
            $query->whereHas('order', fn (Builder $builder) => $builder->where('division_id', $current));
        } elseif ($current === DivisionContext::SHARED) {
            $query->whereHas('order', fn (Builder $builder) => $builder->whereNull('division_id'));
        }

        /** @var User|null $user */
        $user = auth()->user();

        if ($user && ! $user->hasRole('Super Admin')) {
            $divisionIds = $user->accessibleDivisionIds();
            $query->whereHas('order', fn (Builder $builder) => $builder->whereIn('division_id', $divisionIds));
        }

        return $query;
    }
}
