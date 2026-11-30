<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class QuoteFormBlock extends Block
{
    public function type(): string
    {
        return 'quote_form';
    }

    public function label(): string
    {
        return 'Quote form';
    }

    public function icon(): string
    {
        return 'heroicon-o-clipboard-document-list';
    }

    public function description(): string
    {
        return 'Embed the Get a Quote form. Hidden on IT Services.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            'eyebrow' => 'Quote',
            'section_title' => 'Request a quote',
            'intro_text' => '',
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Optional small label above the title.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the form.'),
            Textarea::make('intro_text')
                ->label('Intro text')
                ->rows(2)
                ->helperText('Optional intro under the title.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.quote-form';
    }

    public function isHidden(array $data): bool
    {
        if (parent::isHidden($data)) {
            return true;
        }

        $division = $data['_division'] ?? null;

        if ($division && method_exists($division, 'getAttribute')) {
            return ! (bool) $division->getAttribute('has_quote');
        }

        return false;
    }
}
