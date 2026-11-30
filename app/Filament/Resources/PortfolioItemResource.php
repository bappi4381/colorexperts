<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Resources\PortfolioItemResource\Pages;
use App\Models\Division;
use App\Models\PortfolioItem;
use App\Models\User;
use App\Services\DivisionContext;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PortfolioItemResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = PortfolioItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationLabel = 'Portfolio';

    protected static ?string $modelLabel = 'Portfolio item';

    protected static ?string $pluralModelLabel = 'Portfolio items';

    protected static ?string $navigationGroup = 'Library';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('division_id')
                    ->label('Division')
                    ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->required()
                    ->searchable()
                    ->default(function (): ?int {
                        $current = app(DivisionContext::class)->current();

                        return is_int($current) ? $current : null;
                    }),
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('category')
                    ->maxLength(255)
                    ->helperText('Optional label such as Retouching or Color Grading.'),
                Forms\Components\TextInput::make('video_url')
                    ->label('Video embed URL')
                    ->url()
                    ->maxLength(255)
                    ->helperText('Optional. When set, the item shows a poster that opens this embed.'),
                Forms\Components\TextInput::make('sort_order')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
                SpatieMediaLibraryFileUpload::make('before_image')
                    ->label('Before image')
                    ->collection('before_image')
                    ->image(),
                SpatieMediaLibraryFileUpload::make('after_image')
                    ->label('After image')
                    ->collection('after_image')
                    ->image(),
                SpatieMediaLibraryFileUpload::make('poster')
                    ->label('Video poster')
                    ->collection('poster')
                    ->image()
                    ->helperText('Used when a video URL is set.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('category')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\IconColumn::make('video_url')
                    ->label('Video')
                    ->boolean()
                    ->getStateUsing(fn (PortfolioItem $record): bool => filled($record->video_url)),
                Tables\Columns\TextColumn::make('sort_order')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('division_id')
                    ->label('Division')
                    ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No portfolio items yet');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPortfolioItems::route('/'),
            'create' => Pages\CreatePortfolioItem::route('/create'),
            'view' => Pages\ViewPortfolioItem::route('/{record}'),
            'edit' => Pages\EditPortfolioItem::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<PortfolioItem>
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
