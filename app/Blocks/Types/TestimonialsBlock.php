<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use App\Models\Testimonial;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;

class TestimonialsBlock extends Block
{
    public function type(): string
    {
        return 'testimonials';
    }

    public function label(): string
    {
        return 'Testimonials';
    }

    public function icon(): string
    {
        return 'heroicon-o-chat-bubble-left-right';
    }

    public function description(): string
    {
        return 'Customer quotes pulled from the Testimonials library by ID.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            // Stores source / IDs / max_count / display_style only — never embed testimonial text in block JSON.
            'eyebrow' => '',
            'section_title' => '',
            'subtext' => '',
            'source' => 'all',
            'testimonial_ids' => [],
            'max_count' => 5,
            'display_style' => 'carousel',
            'background' => 'light_gray',
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label('Eyebrow')
                ->helperText('Optional small label above the title, e.g. Clients.'),
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the testimonials.'),
            TextInput::make('subtext')
                ->label('Subtext')
                ->helperText('Optional short line under the title.'),
            Select::make('display_style')
                ->label('Display style')
                ->options([
                    'carousel' => 'Carousel (slider)',
                    'grid' => 'Card grid',
                    'stacked' => 'Stacked list',
                ])
                ->required()
                ->default('carousel')
                ->helperText('How testimonials appear on the page. Saved with this page block.'),
            Select::make('source')
                ->label('Source')
                ->options([
                    'all' => 'All active testimonials',
                    'pick' => 'Pick specific testimonials',
                ])
                ->required()
                ->default('all')
                ->live()
                ->helperText('Show every active testimonial, or choose specific ones by ID.'),
            Select::make('testimonial_ids')
                ->label('Testimonials')
                ->multiple()
                ->searchable()
                ->options(fn (): array => Testimonial::query()
                    ->active()
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn (Testimonial $testimonial): array => [
                        $testimonial->id => $testimonial->name.($testimonial->role ? ' — '.$testimonial->role : ''),
                    ])
                    ->all())
                ->helperText('Only IDs are saved in the page — quote text stays in the library.')
                ->visible(fn (Get $get): bool => $get('source') === 'pick'),
            TextInput::make('max_count')
                ->label('Maximum count')
                ->numeric()
                ->minValue(1)
                ->maxValue(50)
                ->default(5)
                ->helperText('How many testimonials to show at most.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.testimonials';
    }
}
