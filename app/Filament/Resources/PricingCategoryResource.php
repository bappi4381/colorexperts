<?php

namespace App\Filament\Resources;

use App\Enums\PricingButtonMode;
use App\Enums\PricingMediaType;
use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Resources\PricingCategoryResource\Pages;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingCategory;
use App\Models\User;
use App\Services\DivisionContext;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PricingCategoryResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = PricingCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationLabel = 'Pricing';

    protected static ?string $modelLabel = 'Pricing category';

    protected static ?string $pluralModelLabel = 'Pricing categories';

    protected static ?string $navigationGroup = 'Library';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Category')
                    ->schema([
                        Forms\Components\Select::make('division_id')
                            ->label('Owner division')
                            ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                            ->placeholder('Shared')
                            ->nullable()
                            ->searchable()
                            ->default(function (): ?int {
                                $current = app(DivisionContext::class)->current();

                                return is_int($current) ? $current : null;
                            })
                            ->helperText('The division that owns this pricing category.'),
                        Forms\Components\Select::make('alsoShowOnDivisions')
                            ->label('Also show on')
                            ->relationship('alsoShowOnDivisions', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->helperText('Cross-list this category on other divisions without changing ownership.'),
                        Forms\Components\TextInput::make('title')
                            ->label('Title')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Service name shown on pricing cards, e.g. Clipping Path.'),
                        Forms\Components\ColorPicker::make('header_color')
                            ->label('Header color')
                            ->helperText('Accent color for the card header.'),
                        Forms\Components\TextInput::make('starts_from_price')
                            ->label('Starts from price')
                            ->helperText('Headline starting price, e.g. 0.49.'),
                        Forms\Components\TextInput::make('unit_label')
                            ->label('Unit label')
                            ->helperText('What the price is for, e.g. per image or per hour.'),
                        Forms\Components\TextInput::make('daily_capacity')
                            ->label('Daily capacity')
                            ->helperText('Optional capacity number, e.g. 200.'),
                        Forms\Components\TextInput::make('capacity_label')
                            ->label('Capacity label')
                            ->helperText('Label next to capacity, e.g. images / day.'),
                        Forms\Components\TextInput::make('discount_percent')
                            ->label('Discount %')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->helperText('Optional discount badge percentage.'),
                        Forms\Components\Select::make('media_type')
                            ->label('Media type')
                            ->options(collect(PricingMediaType::cases())->mapWithKeys(
                                fn (PricingMediaType $type): array => [$type->value => $type->getLabel()]
                            )->all())
                            ->required()
                            ->default(PricingMediaType::BeforeAfter->value)
                            ->live()
                            ->helperText('Show before/after images or a video thumbnail.'),
                        SpatieMediaLibraryFileUpload::make('before_image')
                            ->label('Before image')
                            ->collection('before_image')
                            ->image()
                            ->visible(fn (Get $get): bool => $get('media_type') !== PricingMediaType::Video->value),
                        SpatieMediaLibraryFileUpload::make('after_image')
                            ->label('After image')
                            ->collection('after_image')
                            ->image()
                            ->visible(fn (Get $get): bool => $get('media_type') !== PricingMediaType::Video->value),
                        SpatieMediaLibraryFileUpload::make('video_thumbnail')
                            ->label('Video thumbnail')
                            ->collection('video_thumbnail')
                            ->image()
                            ->visible(fn (Get $get): bool => $get('media_type') === PricingMediaType::Video->value),
                        Forms\Components\TextInput::make('video_url')
                            ->label('Video URL')
                            ->url()
                            ->visible(fn (Get $get): bool => $get('media_type') === PricingMediaType::Video->value)
                            ->helperText('Link to the demo video.'),
                        Forms\Components\Select::make('button_mode')
                            ->label('Button mode')
                            ->options(collect(PricingButtonMode::cases())->mapWithKeys(
                                fn (PricingButtonMode $mode): array => [$mode->value => $mode->getLabel()]
                            )->all())
                            ->required()
                            ->default(PricingButtonMode::FreeTrialAndQuote->value)
                            ->helperText('Which action buttons appear on the card.'),
                        Forms\Components\Select::make('linked_page_id')
                            ->label('Linked page')
                            ->searchable()
                            ->nullable()
                            ->options(fn (): array => Page::query()->orderBy('title')->pluck('title', 'id')->all())
                            ->helperText('Optional page this category links to.'),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Sort order')
                            ->numeric()
                            ->default(0)
                            ->helperText('Lower numbers appear first. You can also drag rows in the table.'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Inactive categories stay in the library but are not shown on the site.'),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Price rows')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->collapsible()
                            ->defaultItems(0)
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label('Label')
                                    ->required()
                                    ->helperText('What this line covers.'),
                                Forms\Components\TextInput::make('price')
                                    ->label('Price')
                                    ->required()
                                    ->helperText('Price for this line.'),
                                Forms\Components\Toggle::make('highlight')
                                    ->label('Highlight')
                                    ->default(false)
                                    ->helperText('Mark this row as featured.'),
                                Forms\Components\Select::make('linked_page_id')
                                    ->label('Linked page')
                                    ->searchable()
                                    ->nullable()
                                    ->options(fn (): array => Page::query()->orderBy('title')->pluck('title', 'id')->all())
                                    ->helperText('Optional page for this row.'),
                            ])
                            ->columns(2)
                            ->helperText('Drag to reorder price rows for this category.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('starts_from_price')
                    ->label('From')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Owner')
                    ->placeholder('Shared')
                    ->sortable(),
                Tables\Columns\TextColumn::make('alsoShowOnDivisions.name')
                    ->label('Also on')
                    ->badge()
                    ->separator(',')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items'),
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
            ->emptyStateHeading('Add your first pricing category')
            ->emptyStateDescription('Pricing lives in the library. Home blocks only store category IDs.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPricingCategories::route('/'),
            'create' => Pages\CreatePricingCategory::route('/create'),
            'edit' => Pages\EditPricingCategory::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<PricingCategory>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['division', 'alsoShowOnDivisions']);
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
