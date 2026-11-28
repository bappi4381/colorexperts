<?php

namespace App\Filament\Resources;

use App\Enums\MenuLocation;
use App\Filament\Pages\MenuBuilder;
use App\Filament\Resources\MenuResource\Pages;
use App\Models\Division;
use App\Models\Menu;
use App\Models\User;
use App\Services\DivisionContext;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static ?string $navigationIcon = 'heroicon-o-bars-3';

    protected static ?string $navigationLabel = 'Menus';

    protected static ?string $modelLabel = 'Menu';

    protected static ?string $pluralModelLabel = 'Menus';

    protected static ?string $navigationGroup = 'Navigation';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->badge()
                    ->placeholder('Shared')
                    ->sortable(),
                Tables\Columns\TextColumn::make('location')
                    ->badge()
                    ->formatStateUsing(fn (MenuLocation|string $state): string => $state instanceof MenuLocation
                        ? $state->name
                        : MenuLocation::tryFrom($state)?->name ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items'),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
            ])
            ->defaultSort('division_id')
            ->filters([
                Tables\Filters\SelectFilter::make('division_id')
                    ->label('Division')
                    ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->placeholder('All divisions'),
                Tables\Filters\SelectFilter::make('location')
                    ->options(collect(MenuLocation::cases())->mapWithKeys(
                        fn (MenuLocation $location): array => [$location->value => $location->name]
                    )->all()),
            ])
            ->actions([
                Tables\Actions\Action::make('openBuilder')
                    ->label('Open builder')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->url(fn (Menu $record): string => MenuBuilder::getUrl([
                        'division' => $record->division_id ?? 'shared',
                        'location' => $record->location instanceof MenuLocation
                            ? $record->location->value
                            : $record->location,
                    ])),
            ])
            ->bulkActions([]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with('division')
            ->withCount('items');

        $query = app(DivisionContext::class)->applyToQuery($query);

        /** @var User|null $user */
        $user = auth()->user();

        if ($user && ! $user->hasRole('Super Admin')) {
            $divisionIds = $user->accessibleDivisionIds();

            $query->where(function (Builder $builder) use ($divisionIds): void {
                $builder->whereNull('division_id')
                    ->orWhereIn('division_id', $divisionIds);
            });
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMenus::route('/'),
        ];
    }
}
