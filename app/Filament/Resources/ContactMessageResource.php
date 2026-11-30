<?php

namespace App\Filament\Resources;

use App\Enums\ContactMessageStatus;
use App\Enums\ContactMessageType;
use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Resources\ContactMessageResource\Pages;
use App\Models\ContactMessage;
use App\Models\Division;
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

class ContactMessageResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = ContactMessage::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $navigationLabel = 'Contact messages';

    protected static ?string $modelLabel = 'Contact message';

    protected static ?string $pluralModelLabel = 'Contact messages';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('status')
                    ->options(collect(ContactMessageStatus::cases())->mapWithKeys(
                        fn (ContactMessageStatus $status): array => [$status->value => $status->getLabel()]
                    )->all())
                    ->required(),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Message')
                    ->schema([
                        Infolists\Components\TextEntry::make('created_at')->dateTime(),
                        Infolists\Components\TextEntry::make('division.name')->label('Division'),
                        Infolists\Components\TextEntry::make('type')->badge(),
                        Infolists\Components\TextEntry::make('status')->badge(),
                        Infolists\Components\TextEntry::make('name'),
                        Infolists\Components\TextEntry::make('email')->copyable(),
                        Infolists\Components\TextEntry::make('phone')->placeholder('—'),
                        Infolists\Components\TextEntry::make('company')->placeholder('—'),
                        Infolists\Components\TextEntry::make('job_id')->label('Job ID')->placeholder('—'),
                        Infolists\Components\TextEntry::make('subject')->placeholder('—'),
                        Infolists\Components\TextEntry::make('message')->columnSpanFull()->prose(),
                        Infolists\Components\TextEntry::make('ip')->placeholder('—'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('subject')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('division_id')
                    ->label('Division')
                    ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                Tables\Filters\SelectFilter::make('type')
                    ->options(collect(ContactMessageType::cases())->mapWithKeys(
                        fn (ContactMessageType $type): array => [$type->value => $type->getLabel()]
                    )->all()),
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(ContactMessageStatus::cases())->mapWithKeys(
                        fn (ContactMessageStatus $status): array => [$status->value => $status->getLabel()]
                    )->all()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->label('Update status'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No contact messages yet');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContactMessages::route('/'),
            'view' => Pages\ViewContactMessage::route('/{record}'),
            'edit' => Pages\EditContactMessage::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @return Builder<ContactMessage>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('division');
        $query = app(DivisionContext::class)->applyToQuery($query);

        /** @var User|null $user */
        $user = auth()->user();

        if ($user && ! $user->hasRole('Super Admin')) {
            $query->whereIn('division_id', $user->accessibleDivisionIds());
        }

        return $query;
    }
}
