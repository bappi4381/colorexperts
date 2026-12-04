<?php

namespace App\Filament\Resources;

use App\Blocks\BlockRegistry;
use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingDisplayStyle;
use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Pages\PricingBuilder;
use App\Filament\Resources\PageResource\Pages;
use App\Models\Division;
use App\Models\Page;
use App\Models\User;
use App\Services\DivisionContext;
use App\Support\PageValidation;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Support\Colors\Color;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PageResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = Page::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Pages';

    protected static ?string $modelLabel = 'Page';

    protected static ?string $pluralModelLabel = 'Pages';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Page')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Content')
                            ->schema(static::contentSchema()),
                        Forms\Components\Tabs\Tab::make('Blocks')
                            ->schema(static::blocksSchema()),
                        Forms\Components\Tabs\Tab::make('Pricing')
                            ->schema(static::pricingSchema()),
                        Forms\Components\Tabs\Tab::make('SEO')
                            ->schema(static::seoSchema()),
                    ])
                    ->columnSpanFull()
                    ->persistTabInQueryString(),
            ]);
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    protected static function pricingSchema(): array
    {
        return [
            Forms\Components\Placeholder::make('pricing_status')
                ->label('Pricing plan')
                ->content(function (?Page $record): string {
                    if ($record === null || ! $record->exists) {
                        return 'Save the page first, then create a pricing plan.';
                    }

                    $plan = $record->pricingPlan;

                    if ($plan === null) {
                        return 'No pricing plan linked to this page.';
                    }

                    $from = $plan->startsFrom();

                    return sprintf(
                        '%s — from %s%s — %d items — %s',
                        $plan->title(),
                        $from !== null ? '$'.$from : 'n/a',
                        $plan->unit_label ? ' '.$plan->unit_label : '',
                        $plan->items()->count(),
                        $plan->is_active ? 'active' : 'inactive',
                    );
                }),
            Forms\Components\Actions::make([
                FormAction::make('createPricingPlan')
                    ->label('Create pricing plan')
                    ->url(fn (?Page $record): ?string => $record
                        ? PricingPlanResource::getUrl('create', ['page_id' => $record->id])
                        : null)
                    ->visible(fn (?Page $record, Get $get): bool => $record !== null
                        && $record->exists
                        && $record->pricingPlan === null
                        && ! PageTemplate::resolve($get('template'))->isServiceTemplate()),
                FormAction::make('editPricingPlan')
                    ->label('Open full plan editor')
                    ->url(fn (?Page $record): ?string => $record?->pricingPlan
                        ? PricingPlanResource::getUrl('edit', ['record' => $record->pricingPlan])
                        : null)
                    ->visible(fn (?Page $record): bool => $record?->pricingPlan !== null),
                FormAction::make('openPricingBuilder')
                    ->label('Open Pricing builder')
                    ->url(fn (?Page $record): string => PricingBuilder::getUrl([
                        'division' => $record?->division_id,
                    ]))
                    ->visible(fn (?Page $record): bool => $record !== null && $record->exists),
            ]),
            Forms\Components\Placeholder::make('pricing_builder_note')
                ->content('Pricing Builder is for ordering groups only. Edit price rows and samples on this page.'),
            Forms\Components\Group::make()
                ->relationship('pricingPlan')
                ->schema([
                    Forms\Components\Select::make('display_style')
                        ->label('Display style')
                        ->options(collect(PricingDisplayStyle::cases())->mapWithKeys(
                            fn (PricingDisplayStyle $style): array => [$style->value => $style->getLabel()]
                        )->all())
                        ->required()
                        ->default(PricingDisplayStyle::List->value)
                        ->live(),
                    Forms\Components\TextInput::make('unit_label')
                        ->label('Unit label')
                        ->maxLength(255)
                        ->placeholder('per image'),
                    Forms\Components\ColorPicker::make('header_color')
                        ->label('Card accent override')
                        ->helperText('Optional. Leave empty to cycle the default card accent tokens.'),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                    Forms\Components\Repeater::make('items')
                        ->label('Price rows')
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
                            Forms\Components\Toggle::make('is_highlighted')
                                ->label('Highlighted'),
                        ])
                        ->columns(3)
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('display_style') !== PricingDisplayStyle::Tiers->value),
                    Forms\Components\Repeater::make('tiers')
                        ->label('Tier rows')
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0)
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
                                ->maxLength(50)
                                ->placeholder('/hour'),
                            Forms\Components\Toggle::make('is_featured')
                                ->label('Featured'),
                        ])
                        ->columns(2)
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => $get('display_style') === PricingDisplayStyle::Tiers->value),
                    Forms\Components\Repeater::make('samples')
                        ->label('Before / After samples')
                        ->relationship()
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
                        ->columnSpanFull(),
                ])
                ->visible(fn (Get $get, ?Page $record): bool => $record !== null
                    && $record->exists
                    && PageTemplate::resolve($get('template'))->isServiceTemplate())
                ->columnSpanFull(),
            Forms\Components\Placeholder::make('pricing_used_on')
                ->label('Used on')
                ->content(function (?Page $record): string {
                    $plan = $record?->pricingPlan;

                    if ($plan === null) {
                        return '—';
                    }

                    $places = [];
                    $places[] = 'Service page: '.$plan->page?->title;

                    $nodeCount = $plan->nodes()->count();
                    if ($nodeCount > 0) {
                        $places[] = "Pricing builder trees ({$nodeCount})";
                    }

                    $pagesWithBlock = Page::query()
                        ->whereNotNull('blocks')
                        ->get()
                        ->filter(function (Page $page) use ($plan, $record): bool {
                            foreach ($page->blocks ?? [] as $block) {
                                $type = $block['type'] ?? null;
                                $data = $block['data'] ?? [];

                                if ($type === 'service_price_cards') {
                                    $ids = array_map('intval', (array) ($data['page_ids'] ?? []));

                                    return in_array((int) $record?->id, $ids, true);
                                }

                                if ($type !== 'pricing_cards') {
                                    continue;
                                }

                                $source = $data['source'] ?? $data['selection_mode'] ?? null;
                                $ids = $data['pricing_plan_ids'] ?? [];
                                if (in_array($source, ['picked', 'selected'], true) && in_array($plan->id, $ids, true)) {
                                    return true;
                                }
                                if (in_array($source, ['this_page', 'child_pages', 'division_tree', 'featured', 'all_for_division'], true)) {
                                    return $page->id === $plan->page_id || $page->template?->value === 'pricing';
                                }
                            }

                            return false;
                        })
                        ->pluck('title');

                    foreach ($pagesWithBlock as $title) {
                        $places[] = 'Block on: '.$title;
                    }

                    return implode("\n", $places);
                })
                ->visible(fn (?Page $record): bool => $record?->pricingPlan !== null),
        ];
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    protected static function contentSchema(): array
    {
        return [
            Forms\Components\View::make('filament.components.division-banner')
                ->columnSpanFull(),
            Forms\Components\Select::make('division_id')
                ->label('Division')
                ->options(fn (): array => static::divisionOptions())
                ->placeholder('Shared')
                ->nullable()
                ->searchable()
                ->live()
                ->default(function (): ?int {
                    $current = app(DivisionContext::class)->current();

                    return is_int($current) ? $current : null;
                })
                ->helperText('Leave empty for shared content available to every division.')
                ->afterStateUpdated(fn (Set $set) => $set('parent_id', null)),
            Forms\Components\TextInput::make('title')
                ->label('Title')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Set $set, Get $get, ?string $state, string $operation): void {
                    if ($operation === 'create' || blank($get('slug'))) {
                        $set('slug', Str::slug((string) $state));
                    }
                })
                ->helperText('The page name shown in the admin and on the site.'),
            Forms\Components\TextInput::make('slug')
                ->label('Web address')
                ->required()
                ->maxLength(255)
                ->helperText('The URL path for this page, e.g. about-us.')
                ->rules(fn (?Page $record): array => PageValidation::slugRules($record)),
            Forms\Components\Select::make('parent_id')
                ->label('Parent page')
                ->searchable()
                ->nullable()
                ->options(fn (Get $get, ?Page $record): array => static::parentOptions($get('division_id'), $record?->id))
                ->helperText('Optional. Nest this page under another page in the same division.')
                ->rules(fn (Get $get, ?Page $record): array => PageValidation::parentRules($record, $get('division_id'))),
            Forms\Components\Select::make('template')
                ->label('Template')
                ->options(collect(PageTemplate::cases())->mapWithKeys(
                    fn (PageTemplate $template): array => [$template->value => $template->getLabel()]
                )->all())
                ->required()
                ->live()
                ->default(PageTemplate::Standard->value)
                ->helperText(fn (Get $get): string => PageTemplate::tryResolve($get('template'))?->getDescription()
                    ?? 'Choose the layout style for this page.'),
            Forms\Components\Textarea::make('excerpt')
                ->label('Excerpt')
                ->rows(3)
                ->helperText('Short summary used in listings and previews.')
                ->columnSpanFull(),
            SpatieMediaLibraryFileUpload::make('featured_image')
                ->label('Featured image')
                ->collection('featured_image')
                ->image()
                ->imageEditor()
                ->helperText('Main image for this page.'),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(collect(PageStatus::cases())->mapWithKeys(
                    fn (PageStatus $status): array => [$status->value => $status->getLabel()]
                )->all())
                ->required()
                ->default(PageStatus::Draft->value)
                ->live()
                ->helperText('Draft pages are only visible in the admin.'),
            Forms\Components\DateTimePicker::make('published_at')
                ->label('Published at')
                ->seconds(false)
                ->visible(fn (Get $get): bool => $get('status') === PageStatus::Published->value)
                ->helperText('When this page went live.'),
            Forms\Components\Toggle::make('show_in_menu')
                ->label('Show in menu')
                ->default(true)
                ->helperText('Include this page when building menus.'),
            Forms\Components\Toggle::make('is_home')
                ->label('Home page')
                ->helperText('Only one home page is allowed per division.')
                ->rules(fn (Get $get, ?Page $record): array => PageValidation::isHomeRules($record, $get('division_id'))),
        ];
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    protected static function blocksSchema(): array
    {
        return [
            Forms\Components\Builder::make('blocks')
                ->label('Page blocks')
                ->blocks(function (Get $get): array {
                    $template = PageTemplate::resolve($get('template'));
                    $divisionId = $get('division_id');
                    $division = filled($divisionId)
                        ? Division::query()->find($divisionId)
                        : null;

                    return app(BlockRegistry::class)->filamentBuilderBlocks(
                        $template->allowedBlocks(),
                        $division,
                    );
                })
                ->collapsible()
                ->collapsed()
                ->cloneable()
                ->reorderable()
                ->blockNumbers(false)
                ->blockPickerColumns(3)
                ->blockPickerWidth('4xl')
                ->deleteAction(fn (FormAction $action): FormAction => $action->requiresConfirmation())
                ->helperText('Block types are limited by the selected template. IT Services never offers quote or pricing blocks.')
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<int, Forms\Components\Component>
     */
    protected static function seoSchema(): array
    {
        return [
            Forms\Components\TextInput::make('meta_title')
                ->label('Meta title')
                ->maxLength(60)
                ->live(debounce: 300)
                ->hint(fn (Get $get): string => strlen((string) $get('meta_title')).'/60')
                ->helperText('Keep it under 60 characters for search results.'),
            Forms\Components\Textarea::make('meta_description')
                ->label('Meta description')
                ->rows(3)
                ->maxLength(160)
                ->live(debounce: 300)
                ->hint(fn (Get $get): string => strlen((string) $get('meta_description')).'/160')
                ->helperText('Keep it under 160 characters.')
                ->columnSpanFull(),
            Forms\Components\View::make('filament.components.seo-snippet-preview')
                ->viewData(fn (Get $get): array => [
                    'title' => filled($get('meta_title')) ? $get('meta_title') : ($get('title') ?: 'Page title'),
                    'url' => url('/'.($get('slug') ?: 'page-slug')),
                    'description' => $get('meta_description') ?: 'Add a meta description to control how this page appears in search results.',
                ])
                ->columnSpanFull(),
            SpatieMediaLibraryFileUpload::make('og_image')
                ->label('Social share image')
                ->collection('og_image')
                ->image()
                ->imageEditor()
                ->helperText('Image shown when this page is shared on social media.'),
            Forms\Components\TextInput::make('canonical_url')
                ->label('Canonical URL')
                ->url()
                ->helperText('Optional. Use when another URL should be treated as the main version.'),
            Forms\Components\Select::make('robots')
                ->label('Robots')
                ->options([
                    'index,follow' => 'Index, follow',
                    'noindex,follow' => 'No index, follow',
                    'index,nofollow' => 'Index, no follow',
                    'noindex,nofollow' => 'No index, no follow',
                ])
                ->nullable()
                ->helperText('Controls how search engines treat this page.'),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (Page $record): string => $record->indentedTitle()),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->badge()
                    ->color(function (Page $record): string|array {
                        $accent = $record->division?->accent_color;

                        if (blank($accent)) {
                            return 'gray';
                        }

                        return Color::hex($accent);
                    })
                    ->formatStateUsing(fn (?string $state): string => $state ?? 'Shared'),
                Tables\Columns\TextColumn::make('template')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => PageTemplate::tryResolve($state)?->getLabel()
                        ?? (is_scalar($state) ? (string) $state : '')),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
                Tables\Columns\IconColumn::make('show_in_menu')
                    ->label('Menu')
                    ->boolean(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->description(fn (Page $record): ?string => $record->updater?->name),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                Tables\Filters\SelectFilter::make('division_id')
                    ->label('Division')
                    ->options(fn (): array => static::divisionOptions()),
                Tables\Filters\SelectFilter::make('template')
                    ->options(collect(PageTemplate::cases())->mapWithKeys(
                        fn (PageTemplate $template): array => [$template->value => $template->getLabel()]
                    )->all()),
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(PageStatus::cases())->mapWithKeys(
                        fn (PageStatus $status): array => [$status->value => $status->getLabel()]
                    )->all()),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('duplicate')
                    ->label('Duplicate')
                    ->icon('heroicon-o-document-duplicate')
                    ->action(fn (Page $record) => static::duplicatePage($record)),
                Tables\Actions\Action::make('preview')
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Page $record): string => static::previewUrl($record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('viewOnSite')
                    ->label('View on site')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Page $record): string => url($record->publicUrl()))
                    ->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => $record->status === PageStatus::Published),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Create your first page')
            ->emptyStateDescription('Pages hold your site content, built from reusable blocks.')
            ->emptyStateIcon('heroicon-o-document-text')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Page>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->with(['division', 'updater', 'parent']);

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

    /**
     * @return array<int|string, string>
     */
    public static function divisionOptions(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        $query = Division::query()->orderBy('sort_order');

        if ($user && ! $user->hasRole('Super Admin')) {
            $query->whereIn('id', $user->accessibleDivisionIds());
        }

        return $query->pluck('name', 'id')->all();
    }

    /**
     * @return array<int, string>
     */
    public static function parentOptions(mixed $divisionId, ?int $excludeId = null): array
    {
        $query = Page::query()->orderBy('title');

        if ($divisionId === null || $divisionId === '' || $divisionId === 'null') {
            $query->whereNull('division_id');
        } else {
            $query->where('division_id', $divisionId);
        }

        if ($excludeId !== null) {
            $query->whereKeyNot($excludeId);
        }

        return $query->pluck('title', 'id')->all();
    }

    public static function duplicatePage(Page $record): Page
    {
        $copy = $record->replicate([
            'slug',
            'created_by',
            'updated_by',
        ]);

        $copy->title = $record->title.' (Copy)';
        $copy->slug = static::uniqueSlugFromTitle($copy->title);
        $copy->status = PageStatus::Draft;
        $copy->is_home = false;
        $copy->published_at = null;
        $copy->created_by = auth()->id();
        $copy->updated_by = auth()->id();
        $copy->save();

        return $copy;
    }

    public static function uniqueSlugFromTitle(string $title): string
    {
        $base = Str::slug($title) ?: 'page';
        $slug = $base;
        $i = 1;

        while (Page::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    public static function previewUrl(Page $page): string
    {
        return URL::temporarySignedRoute(
            'pages.preview',
            now()->addHours(2),
            ['page' => $page],
        );
    }
}
