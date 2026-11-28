<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;

class BeforeAfterBlock extends Block
{
    public function type(): string
    {
        return 'before_after';
    }

    public function label(): string
    {
        return 'Before / after';
    }

    public function icon(): string
    {
        return 'heroicon-o-arrows-right-left';
    }

    public function description(): string
    {
        return 'Side-by-side before and after images with a caption.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'before_image' => null,
            'after_image' => null,
            'caption' => null,
        ]);
    }

    public function schema(): array
    {
        return [
            FileUpload::make('before_image')
                ->label('Before image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->required()
                ->helperText('The “before” photo.'),
            FileUpload::make('after_image')
                ->label('After image')
                ->image()
                ->disk('public')
                ->directory('pages/blocks')
                ->visibility('public')
                ->required()
                ->helperText('The “after” photo.'),
            TextInput::make('caption')
                ->label('Caption')
                ->helperText('Short note under the comparison.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.before-after';
    }
}
