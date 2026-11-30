<?php

namespace App\Filament\Resources;

use App\Enums\PostStatus;
use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Resources\PostResource\Pages;
use App\Models\Division;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Services\DivisionContext;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = Post::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationLabel = 'Posts';

    protected static ?string $modelLabel = 'Post';

    protected static ?string $pluralModelLabel = 'Posts';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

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
                    ->helperText('Leave empty for a shared post available to every division.'),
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
                    ->helperText('Post headline shown in the admin and on the site.'),
                Forms\Components\TextInput::make('slug')
                    ->label('Web address')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('The URL path for this post.'),
                Forms\Components\Select::make('category_id')
                    ->label('Category')
                    ->nullable()
                    ->searchable()
                    ->options(fn (): array => PostCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->helperText('Optional category. Categories are global across divisions.'),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(collect(PostStatus::cases())->mapWithKeys(
                        fn (PostStatus $status): array => [$status->value => $status->getLabel()]
                    )->all())
                    ->required()
                    ->default(PostStatus::Draft->value)
                    ->helperText('Only published posts appear in Latest posts blocks.'),
                Forms\Components\DateTimePicker::make('published_at')
                    ->label('Published at')
                    ->helperText('When this post went live. Used for ordering latest posts.'),
                Forms\Components\Textarea::make('excerpt')
                    ->label('Excerpt')
                    ->rows(2)
                    ->columnSpanFull()
                    ->helperText('Short summary for cards and listings.'),
                Forms\Components\RichEditor::make('content')
                    ->label('Content')
                    ->columnSpanFull()
                    ->helperText('Full post body.'),
                Forms\Components\TextInput::make('meta_title')
                    ->label('SEO title')
                    ->maxLength(255)
                    ->helperText('Optional. Falls back to the post title.'),
                Forms\Components\Textarea::make('meta_description')
                    ->label('SEO description')
                    ->rows(2)
                    ->columnSpanFull()
                    ->helperText('Optional. Falls back to the excerpt. OG image uses the featured image.'),
                SpatieMediaLibraryFileUpload::make('featured_image')
                    ->label('Featured image')
                    ->collection('featured_image')
                    ->image()
                    ->helperText('Main image for this post (also used as OG image).'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Category')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->placeholder('Shared')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
                Tables\Columns\TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(PostStatus::cases())->mapWithKeys(
                        fn (PostStatus $status): array => [$status->value => $status->getLabel()]
                    )->all()),
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Category')
                    ->options(fn (): array => PostCategory::query()->orderBy('name')->pluck('name', 'id')->all()),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Write your first post')
            ->emptyStateDescription('Posts live in Content. Latest posts blocks only store count and category filters.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Post>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->with(['division', 'category']);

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
