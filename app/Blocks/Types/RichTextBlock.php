<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\RichEditor;

class RichTextBlock extends Block
{
    public function type(): string
    {
        return 'rich_text';
    }

    public function label(): string
    {
        return 'Rich text';
    }

    public function icon(): string
    {
        return 'heroicon-o-document-text';
    }

    public function description(): string
    {
        return 'Formatted text content with headings, lists, and links.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'content' => '',
        ]);
    }

    public function schema(): array
    {
        return [
            RichEditor::make('content')
                ->label('Content')
                ->required()
                ->helperText('Write the page section in plain language. Use headings to break up long copy.')
                ->columnSpanFull(),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.rich-text';
    }
}
