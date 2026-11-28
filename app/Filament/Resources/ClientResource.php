<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Resources\ClientResource\Pages;
use App\Models\Client;
use App\Models\Division;
use App\Models\User;
use App\Services\DivisionContext;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = Client::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = 'Clients';

    protected static ?string $modelLabel = 'Client';

    protected static ?string $pluralModelLabel = 'Clients';

    protected static ?string $navigationGroup = 'Library';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('division_id')
                    ->label('Division')
                    ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->placeholder('Shared')
                    ->nullable()
                    ->searchable()
                    ->default(function (): ?int {
                        $current = app(DivisionContext::class)->current();

                        return is_int($current) ? $current : null;
                    })
                    ->helperText('Leave empty for a shared client logo available to every division.'),
                Forms\Components\TextInput::make('name')
                    ->label('Name')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Client or partner name.'),
                Forms\Components\TextInput::make('url')
                    ->label('Website URL')
                    ->url()
                    ->maxLength(255)
                    ->helperText('Optional link when the logo is clicked.'),
                SpatieMediaLibraryFileUpload::make('logo')
                    ->label('Logo')
                    ->collection('logo')
                    ->image()
                    ->helperText('Upload the client logo image.'),
                Forms\Components\TextInput::make('sort_order')
                    ->label('Sort order')
                    ->numeric()
                    ->default(0)
                    ->helperText('Lower numbers appear first. You can also drag rows in the table.'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->helperText('Inactive clients stay in the library but are not shown on the site.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('logo')
                    ->collection('logo')
                    ->label('Logo'),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('url')
                    ->label('URL')
                    ->toggleable()
                    ->placeholder('—')
                    ->limit(40),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->placeholder('Shared')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Add your first client')
            ->emptyStateDescription('Client logos live in the library. Page blocks only store filters, not logo paths.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'edit' => Pages\EditClient::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Client>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['division']);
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
}
