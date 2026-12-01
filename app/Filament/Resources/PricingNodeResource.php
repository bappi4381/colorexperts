<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PricingNodeResource\Pages;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Gate;

class PricingNodeResource extends Resource
{
    protected static ?string $model = PricingNode::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Group title')
                    ->disabled(),
                Forms\Components\Section::make('Before / After samples')
                    ->description('Group-level samples appear above the plans in this group on the pricing page.')
                    ->schema([
                        Forms\Components\Repeater::make('samples')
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
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'edit' => Pages\EditPricingNode::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canViewAny(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return Gate::allows('viewAny', PricingPlan::class);
    }

    public static function canDelete($record): bool
    {
        return false;
    }
}
