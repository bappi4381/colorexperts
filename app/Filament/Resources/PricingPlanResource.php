<?php

namespace App\Filament\Resources;

use App\Enums\PricingButtonMode;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingMediaType;
use App\Enums\PricingStartsFromMode;
use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Pages\PricingBuilder;
use App\Filament\Resources\PricingPlanResource\Pages;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingPlan;
use App\Models\User;
use App\Services\DivisionContext;
use App\Support\PricingBulkPaste;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PricingPlanResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = PricingPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationLabel = 'Pricing plans';

    protected static ?string $modelLabel = 'Pricing plan';

    protected static ?string $pluralModelLabel = 'Pricing plans';

    protected static ?string $navigationGroup = 'Library';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title_override';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Basics')
                    ->schema([
                        Forms\Components\Select::make('page_id')
                            ->label('Linked page')
                            ->searchable()
                            ->required()
                            ->options(fn (): array => Page::query()->orderBy('title')->pluck('title', 'id')->all())
                            ->helperText('One plan per page — the page title is used when no override is set.')
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('division_id')
                            ->label('Owner division')
                            ->options(fn (): array => Division::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                            ->placeholder('Inherit from page')
                            ->nullable()
                            ->searchable(),
                        Forms\Components\TextInput::make('title_override')
                            ->label('Title override')
                            ->maxLength(255),
                        Forms\Components\ColorPicker::make('header_color')
                            ->label('Header color'),
                        Forms\Components\Select::make('button_mode')
                            ->label('Button mode')
                            ->options(collect(PricingButtonMode::cases())->mapWithKeys(
                                fn (PricingButtonMode $mode): array => [$mode->value => $mode->getLabel()]
                            )->all())
                            ->required()
                            ->default(PricingButtonMode::FreeTrialAndQuote->value),
                        Forms\Components\Select::make('display_style')
                            ->label('Display style')
                            ->options(collect(PricingDisplayStyle::cases())->mapWithKeys(
                                fn (PricingDisplayStyle $style): array => [$style->value => $style->getLabel()]
                            )->all())
                            ->required()
                            ->default(PricingDisplayStyle::List->value)
                            ->live()
                            ->helperText(fn (Get $get): string => PricingDisplayStyle::tryFrom((string) $get('display_style'))?->getDescription()
                                ?? 'Choose list (Image) or tiers (Video).'),
                        Forms\Components\Toggle::make('is_featured')
                            ->label('Featured'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Media')
                    ->schema([
                        Forms\Components\Select::make('media_type')
                            ->label('Media type')
                            ->options(collect(PricingMediaType::cases())->mapWithKeys(
                                fn (PricingMediaType $type): array => [$type->value => $type->getLabel()]
                            )->all())
                            ->required()
                            ->default(PricingMediaType::BeforeAfter->value)
                            ->live(),
                        Forms\Components\Repeater::make('samples')
                            ->label('Before / After samples')
                            ->relationship('samples')
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->collapsible()
                            ->defaultItems(0)
                            ->schema([
                                Forms\Components\TextInput::make('caption')
                                    ->label('Caption')
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                SpatieMediaLibraryFileUpload::make('before')
                                    ->label('Before image')
                                    ->collection('before')
                                    ->image(),
                                SpatieMediaLibraryFileUpload::make('after')
                                    ->label('After image')
                                    ->collection('after')
                                    ->image(),
                            ])
                            ->columns(2)
                            ->columnSpanFull()
                            ->visible(fn (Get $get): bool => $get('media_type') !== PricingMediaType::Video->value),
                        SpatieMediaLibraryFileUpload::make('thumbnail')
                            ->label('Video thumbnail')
                            ->collection('thumbnail')
                            ->image()
                            ->visible(fn (Get $get): bool => $get('media_type') === PricingMediaType::Video->value),
                        Forms\Components\TextInput::make('video_url')
                            ->label('Video URL')
                            ->url()
                            ->visible(fn (Get $get): bool => $get('media_type') === PricingMediaType::Video->value),
                    ])
                    ->columns(2)
                    ->visible(fn (Get $get): bool => $get('display_style') !== PricingDisplayStyle::Tiers->value),
                Forms\Components\Section::make('Numbers')
                    ->schema([
                        Forms\Components\Select::make('starts_from_mode')
                            ->label('Starts from')
                            ->options(collect(PricingStartsFromMode::cases())->mapWithKeys(
                                fn (PricingStartsFromMode $mode): array => [$mode->value => $mode->getLabel()]
                            )->all())
                            ->required()
                            ->default(PricingStartsFromMode::Auto->value)
                            ->live(),
                        Forms\Components\TextInput::make('starts_from')
                            ->label('Manual starts from')
                            ->numeric()
                            ->visible(fn (Get $get): bool => $get('starts_from_mode') === PricingStartsFromMode::Manual->value),
                        Forms\Components\TextInput::make('unit_label')
                            ->label('Unit label')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('daily_capacity')
                            ->label('Daily capacity')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('capacity_label')
                            ->label('Capacity label')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('discount_percent')
                            ->label('Discount %')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100),
                    ])
                    ->columns(2)
                    ->visible(fn (Get $get): bool => $get('display_style') !== PricingDisplayStyle::Tiers->value),
                Forms\Components\Section::make('Items')
                    ->schema([
                        Forms\Components\Textarea::make('bulk_paste_input')
                            ->label('Bulk paste')
                            ->helperText('One row per line: Label<TAB>1.99, or Label - $1.99')
                            ->rows(4)
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('applyBulkPaste')
                                ->label('Add parsed rows')
                                ->action(function (Get $get, Forms\Set $set): void {
                                    $parsed = PricingBulkPaste::parse((string) ($get('bulk_paste_input') ?? ''));

                                    if ($parsed === []) {
                                        Notification::make()
                                            ->title('No rows parsed')
                                            ->warning()
                                            ->send();

                                        return;
                                    }

                                    $items = $get('items') ?? [];

                                    foreach ($parsed as $row) {
                                        $items[] = [
                                            'label' => $row['label'],
                                            'price' => $row['price'],
                                            'note' => null,
                                            'is_highlighted' => false,
                                            'page_id' => null,
                                        ];
                                    }

                                    $set('items', $items);
                                    $set('bulk_paste_input', '');

                                    Notification::make()
                                        ->title('Rows added to repeater')
                                        ->success()
                                        ->send();
                                }),
                        ])->columnSpanFull(),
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
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('price')
                                    ->label('Price')
                                    ->required()
                                    ->numeric()
                                    ->minValue(0),
                                Forms\Components\Textarea::make('note')
                                    ->label('Note')
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Forms\Components\Toggle::make('is_highlighted')
                                    ->label('Highlighted'),
                                Forms\Components\Select::make('page_id')
                                    ->label('Linked page')
                                    ->searchable()
                                    ->nullable()
                                    ->options(fn (): array => Page::query()->orderBy('title')->pluck('title', 'id')->all()),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (Get $get): bool => $get('display_style') !== PricingDisplayStyle::Tiers->value),
                Forms\Components\Section::make('Tiers')
                    ->schema([
                        Forms\Components\Repeater::make('tiers')
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->collapsible()
                            ->defaultItems(3)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Name')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('price')
                                    ->label('Price')
                                    ->required()
                                    ->maxLength(50),
                                Forms\Components\TextInput::make('unit')
                                    ->label('Unit')
                                    ->default('/hour')
                                    ->maxLength(50),
                                Forms\Components\Toggle::make('is_featured')
                                    ->label('Featured'),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('factors_note')
                            ->label('Factors note')
                            ->default('Pricing varies based on the following factors:')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TagsInput::make('factors')
                            ->label('Factors')
                            ->placeholder('Add a factor')
                            ->helperText('Press Enter after each factor.')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (Get $get): bool => $get('display_style') === PricingDisplayStyle::Tiers->value),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('page.title')
                    ->label('Page')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('title_override')
                    ->label('Override')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Owner')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('display_style')
                    ->label('Style')
                    ->badge(),
                Tables\Columns\TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items'),
                Tables\Columns\TextColumn::make('tiers_count')
                    ->counts('tiers')
                    ->label('Tiers'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPricingPlans::route('/'),
            'create' => Pages\CreatePricingPlan::route('/create'),
            'edit' => Pages\EditPricingPlan::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<PricingPlan>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['division', 'page']);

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

    public static function getNavigationUrl(): string
    {
        $context = app(DivisionContext::class)->current();
        $division = is_int($context) ? $context : (Division::image()?->id ?? '');

        return PricingBuilder::getUrl([
            'division' => $division,
        ]);
    }
}
