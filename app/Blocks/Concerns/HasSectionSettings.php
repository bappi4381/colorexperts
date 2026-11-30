<?php

namespace App\Blocks\Concerns;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;

trait HasSectionSettings
{
    /**
     * @return array<string, mixed>
     */
    public function sectionSettingsDefaults(): array
    {
        return [
            'background' => 'white',
            'custom_background_color' => null,
            'spacing' => 'normal',
            'hidden' => false,
        ];
    }

    /**
     * @return list<Component>
     */
    public function sectionSettingsSchema(): array
    {
        return [
            Section::make('Section settings')
                ->description('Background, spacing, and visibility for this section.')
                ->collapsed()
                ->schema([
                    Select::make('background')
                        ->label('Background')
                        ->options([
                            'white' => 'White',
                            'light_gray' => 'Grey (paper)',
                            'brand_dark' => 'Accent',
                            'custom' => 'Custom color',
                        ])
                        ->required()
                        ->default('white')
                        ->live()
                        ->helperText('White, grey (paper), or accent. Custom keeps a saved hex when needed.'),
                    ColorPicker::make('custom_background_color')
                        ->label('Custom background color')
                        ->helperText('Used only when Background is set to Custom.')
                        ->visible(fn (Get $get): bool => $get('background') === 'custom'),
                    Select::make('spacing')
                        ->label('Spacing')
                        ->options([
                            'small' => 'Small',
                            'normal' => 'Normal',
                            'large' => 'Large',
                        ])
                        ->required()
                        ->default('normal')
                        ->helperText('Vertical padding above and below this section.'),
                    Toggle::make('hidden')
                        ->label('Hide this section')
                        ->helperText('Hidden sections stay in the page builder but do not show on the front site.')
                        ->default(false),
                ])
                ->columnSpanFull(),
        ];
    }
}
