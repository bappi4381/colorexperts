<?php

namespace App\Blocks\Types;

use App\Blocks\Block;
use App\Models\Division;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class ClientsLogosBlock extends Block
{
    public function type(): string
    {
        return 'clients_logos';
    }

    public function label(): string
    {
        return 'Client logos';
    }

    public function icon(): string
    {
        return 'heroicon-o-building-office';
    }

    public function description(): string
    {
        return 'Client logos from the Clients library, filtered by division when needed.';
    }

    public function defaultData(): array
    {
        return $this->withSectionDefaults([
            // Stores filter IDs / counts only — logo files stay on Client media.
            'section_title' => 'Trusted by e-commerce brands worldwide',
            'subtext' => '',
            'source' => 'collection',
            'division_filter' => null,
            'max_count' => null,
            'background' => 'light_gray',
        ]);
    }

    public function schema(): array
    {
        return [
            TextInput::make('section_title')
                ->label('Section title')
                ->helperText('Optional heading above the logos.'),
            TextInput::make('subtext')
                ->label('Subtext')
                ->helperText('Optional short line under the title.'),
            Select::make('source')
                ->label('Source')
                ->options([
                    'collection' => 'Clients collection',
                ])
                ->required()
                ->default('collection')
                ->helperText('Logos come from the Clients library — paths are not stored in this block.'),
            Select::make('division_filter')
                ->label('Division filter')
                ->nullable()
                ->placeholder('All / shared')
                ->options(fn (): array => Division::query()
                    ->orderBy('sort_order')
                    ->pluck('name', 'id')
                    ->all())
                ->helperText('Optional. Limit to clients for one division (shared clients still apply on the front).'),
            TextInput::make('max_count')
                ->label('Maximum count')
                ->numeric()
                ->minValue(1)
                ->maxValue(100)
                ->helperText('Optional. Leave blank to show all matching clients.'),
            ...$this->sectionSettingsSchema(),
        ];
    }

    public function view(): string
    {
        return 'blocks.clients-logos';
    }
}
