<?php

namespace App\Filament\Resources;

use App\Enums\QuoteStatus;
use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Resources\QuoteRequestResource\Pages;
use App\Models\Division;
use App\Models\QuoteRequest;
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

class QuoteRequestResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = QuoteRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Quote requests';

    protected static ?string $modelLabel = 'Quote request';

    protected static ?string $pluralModelLabel = 'Quote requests';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(collect(QuoteStatus::cases())->mapWithKeys(
                        fn (QuoteStatus $status): array => [$status->value => $status->getLabel()]
                    )->all())
                    ->required(),
                Forms\Components\TextInput::make('job_id')
                    ->label('Job ID')
                    ->maxLength(255),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Request')
                    ->schema([
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Date')
                            ->dateTime(),
                        Infolists\Components\TextEntry::make('division.name')
                            ->label('Division'),
                        Infolists\Components\TextEntry::make('status')
                            ->badge(),
                        Infolists\Components\TextEntry::make('job_id')
                            ->label('Job ID')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('name'),
                        Infolists\Components\TextEntry::make('email')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('phone')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('website')
                            ->placeholder('—')
                            ->url(fn (?string $state): ?string => $state, true),
                        Infolists\Components\TextEntry::make('service')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('instructions')
                            ->columnSpanFull()
                            ->prose(),
                        Infolists\Components\TextEntry::make('details')
                            ->label('Details')
                            ->formatStateUsing(function ($state): string {
                                if (! is_array($state) || $state === []) {
                                    return '—';
                                }

                                return collect($state)
                                    ->map(function ($value, $key): string {
                                        $label = str_replace('_', ' ', (string) $key);
                                        $rendered = is_array($value) ? implode(', ', $value) : (string) $value;

                                        return "{$label}: {$rendered}";
                                    })
                                    ->implode("\n");
                            })
                            ->columnSpanFull()
                            ->placeholder('—'),
                    ])
                    ->columns(2),
                Infolists\Components\Section::make('Attachments')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('media')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('file_name')
                                    ->label('File'),
                                Infolists\Components\TextEntry::make('human_readable_size')
                                    ->label('Size'),
                                Infolists\Components\TextEntry::make('id')
                                    ->label('Download')
                                    ->formatStateUsing(fn (): string => 'Download')
                                    ->url(fn ($state, $record): string => route('admin.quote-attachments.download', [
                                        'quoteRequest' => $record,
                                        'media' => $state,
                                    ])),
                            ])
                            ->columns(3)
                            ->placeholder('No attachments'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('service')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('attachments_count')
                    ->label('Files')
                    ->counts('media')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('division_id')
                    ->label('Division')
                    ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(QuoteStatus::cases())->mapWithKeys(
                        fn (QuoteStatus $status): array => [$status->value => $status->getLabel()]
                    )->all()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->label('Update status'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No quote requests yet');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuoteRequests::route('/'),
            'view' => Pages\ViewQuoteRequest::route('/{record}'),
            'edit' => Pages\EditQuoteRequest::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @return Builder<QuoteRequest>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['division', 'media']);
        $query = app(DivisionContext::class)->applyToQuery($query);

        /** @var User|null $user */
        $user = auth()->user();

        if ($user && ! $user->hasRole('Super Admin')) {
            $divisionIds = $user->accessibleDivisionIds();
            $query->whereIn('division_id', $divisionIds);
        }

        return $query;
    }
}
