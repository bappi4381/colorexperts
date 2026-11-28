<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\Textarea;

class HtmlBlock extends Block
{
    public function type(): string
    {
        return 'html';
    }

    public function label(): string
    {
        return 'HTML';
    }

    public function icon(): string
    {
        return 'heroicon-o-code-bracket';
    }

    public function description(): string
    {
        return 'Raw HTML for advanced embeds. Use with care.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'html' => '',
        ]);
    }

    public function schema(): array
    {
        return [
            Textarea::make('html')
                ->label('HTML')
                ->rows(8)
                ->required()
                ->helperText('Advanced: paste trusted HTML only. Invalid markup can break the page.')
                ->columnSpanFull(),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.html';
    }
}
