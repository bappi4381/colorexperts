<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasDivisionContext;
use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Division;
use App\Models\Testimonial;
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

class TestimonialResource extends Resource
{
    use HasDivisionContext;

    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Testimonials';

    protected static ?string $modelLabel = 'Testimonial';

    protected static ?string $pluralModelLabel = 'Testimonials';

    protected static ?string $navigationGroup = 'Library';

    protected static ?int $navigationSort = 1;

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
                    ->helperText('Leave empty for a shared testimonial available to every division.'),
                Forms\Components\TextInput::make('name')
                    ->label('Name')
                    ->required()
                    ->maxLength(255)
                    ->helperText('The customer’s name.'),
                Forms\Components\TextInput::make('role')
                    ->label('Role / company')
                    ->maxLength(255)
                    ->helperText('Job title or company name.'),
                Forms\Components\TextInput::make('country')
                    ->label('Country')
                    ->maxLength(255)
                    ->helperText('Optional country for display.'),
                Forms\Components\Textarea::make('text')
                    ->label('Quote')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull()
                    ->helperText('What they said — stored in the library, not in page blocks.'),
                Forms\Components\TextInput::make('rating')
                    ->label('Rating')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(5)
                    ->helperText('Optional star rating from 1 to 5.'),
                SpatieMediaLibraryFileUpload::make('avatar')
                    ->label('Avatar')
                    ->collection('avatar')
                    ->image()
                    ->avatar()
                    ->helperText('Optional profile photo.'),
                Forms\Components\TextInput::make('sort_order')
                    ->label('Sort order')
                    ->numeric()
                    ->default(0)
                    ->helperText('Lower numbers appear first. You can also drag rows in the table.'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->helperText('Inactive testimonials stay in the library but are not shown on the site.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('avatar')
                    ->collection('avatar')
                    ->circular()
                    ->label('Avatar'),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('role')
                    ->label('Role')
                    ->toggleable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('division.name')
                    ->label('Division')
                    ->placeholder('Shared')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rating')
                    ->toggleable()
                    ->placeholder('—'),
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
            ->emptyStateHeading('Add your first testimonial')
            ->emptyStateDescription('Quotes live in the library. Page blocks only store which testimonials to show.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }

    /**
     * @return Builder<Testimonial>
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
