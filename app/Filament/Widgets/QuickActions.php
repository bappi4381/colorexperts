<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\MediaResource;
use App\Filament\Resources\PageResource;
use Filament\Widgets\Widget;

class QuickActions extends Widget
{
    protected static string $view = 'filament.widgets.quick-actions';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    public function getActions(): array
    {
        return array_values(array_filter([
            [
                'label' => 'New page',
                'url' => PageResource::getUrl('create'),
                'icon' => 'heroicon-o-document-plus',
            ],
            [
                'label' => 'Upload media',
                'url' => MediaResource::getUrl('create'),
                'icon' => 'heroicon-o-photo',
            ],
            [
                'label' => 'Settings',
                'url' => ManageSettings::getUrl(),
                'icon' => 'heroicon-o-cog-6-tooth',
            ],
        ]));
    }
}
