<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DivisionResource\Pages;
use App\Models\Division;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class DivisionResource extends Resource
{
    protected static ?string $model = Division::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Site';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\View::make('filament.components.division-banner')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('slug')
                    ->disabled()
                    ->dehydrated(false),
                Forms\Components\TextInput::make('tagline')
                    ->maxLength(255),
                Forms\Components\ColorPicker::make('accent_color')
                    ->required()
                    ->live(),
                Forms\Components\Placeholder::make('accent_preview')
                    ->label('Accent preview')
                    ->content(function (Get $get): HtmlString {
                        $color = $get('accent_color') ?: '#2563EB';

                        return new HtmlString(
                            '<span style="display:inline-flex;align-items:center;gap:0.5rem;">'
                            .'<span style="display:inline-block;width:1.25rem;height:1.25rem;border-radius:9999px;background:'.$color.';"></span>'
                            .'<span>'.$color.'</span>'
                            .'</span>'
                        );
                    }),
                SpatieMediaLibraryFileUpload::make('logo')
                    ->collection('logo')
                    ->image()
                    ->imageEditor(),
                SpatieMediaLibraryFileUpload::make('sticky_logo')
                    ->collection('sticky_logo')
                    ->image()
                    ->imageEditor(),
                Forms\Components\TextInput::make('sort_order')
                    ->numeric()
                    ->required()
                    ->default(0),
                Forms\Components\Toggle::make('is_active')
                    ->required()
                    ->default(true),
                Forms\Components\Toggle::make('has_quote')
                    ->label('Has quote')
                    ->helperText('When off, quote routes and CTAs are hidden for this division.')
                    ->default(true),
                Forms\Components\Toggle::make('has_payment')
                    ->label('Has payment')
                    ->helperText('When off, Payment links are hidden for this division.')
                    ->default(true),
                Forms\Components\Toggle::make('has_upload')
                    ->label('Has upload')
                    ->helperText('When off, Upload Files is hidden for this division.')
                    ->default(true),
                Forms\Components\TextInput::make('cta_label')
                    ->label('Primary CTA label')
                    ->maxLength(255)
                    ->helperText('e.g. Get a Quote or Contact Us.'),
                Forms\Components\TextInput::make('cta_url')
                    ->label('Primary CTA URL')
                    ->maxLength(255)
                    ->helperText('Site path such as /get-a-quote or /it/contact.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('logo')
                    ->collection('logo')
                    ->circular()
                    ->label('Logo'),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\ColorColumn::make('accent_color')
                    ->label('Accent'),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDivisions::route('/'),
            'edit' => Pages\EditDivision::route('/{record}/edit'),
        ];
    }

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
}
