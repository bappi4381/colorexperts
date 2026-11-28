<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;

class GalleryBlock extends Block
{
    public function type(): string
    {
        return 'gallery';
    }

    public function label(): string
    {
        return 'Gallery';
    }

    public function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public function description(): string
    {
        return 'Grid of images in 2, 3, or 4 columns.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'images' => [],
            'columns' => 3,
        ]);
    }

    public function schema(): array
    {
        return [
            FileUpload::make('images')
                ->label('Images')
                ->image()
                ->multiple()
                ->reorderable()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->required()
                ->helperText('Upload one or more gallery images. Drag to reorder.')
                ->columnSpanFull(),
            Select::make('columns')
                ->label('Columns')
                ->options([
                    2 => '2 columns',
                    3 => '3 columns',
                    4 => '4 columns',
                ])
                ->required()
                ->default(3)
                ->helperText('How many images per row on desktop.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.gallery';
    }
}
