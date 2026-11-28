<?php

namespace App\Filament\Widgets;

use App\Enums\MenuLocation;
use App\Enums\PageStatus;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\DivisionResource;
use App\Filament\Resources\PageResource;
use App\Models\Division;
use App\Models\Menu;
use App\Models\Page;
use App\Services\SettingsService;
use Filament\Widgets\Widget;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SetupChecklist extends Widget
{
    protected static string $view = 'filament.widgets.setup-checklist';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return collect(static::checklistItems())->contains(fn (array $item): bool => ! $item['done']);
    }

    public function isComplete(): bool
    {
        return collect($this->getItems())->every(fn (array $item): bool => $item['done']);
    }

    /**
     * @return list<array{label: string, done: bool, url: string|null}>
     */
    public function getItems(): array
    {
        return static::checklistItems();
    }

    /**
     * @return list<array{label: string, done: bool, url: string|null}>
     */
    public static function checklistItems(): array
    {
        $settings = app(SettingsService::class);
        $phones = $settings->get('phones', []) ?: [];
        $emails = $settings->get('emails', []) ?: [];

        $hasLogo = Media::query()
            ->where('model_type', (new Division)->getMorphClass())
            ->whereIn('collection_name', ['logo', 'sticky_logo'])
            ->exists();

        $hasContact = filled($phones) || filled($emails);

        $hasHomeContent = Page::query()
            ->where('is_home', true)
            ->get()
            ->contains(function (Page $page): bool {
                $blocks = $page->blocks;

                return is_array($blocks) && count(array_filter($blocks)) > 0;
            });

        $hasMainMenuItems = Menu::query()
            ->where('location', MenuLocation::Main)
            ->whereHas('items')
            ->exists();

        $publishedCount = Page::query()
            ->where('status', PageStatus::Published)
            ->count();

        return [
            [
                'label' => 'Upload logos',
                'done' => $hasLogo,
                'url' => DivisionResource::getUrl('index'),
            ],
            [
                'label' => 'Set contact details',
                'done' => $hasContact,
                'url' => ManageSettings::getUrl(),
            ],
            [
                'label' => 'Create Home page content',
                'done' => $hasHomeContent,
                'url' => PageResource::getUrl('index'),
            ],
            [
                'label' => 'Build the main menu',
                'done' => $hasMainMenuItems,
                'url' => null,
            ],
            [
                'label' => 'Publish 3 pages',
                'done' => $publishedCount >= 3,
                'url' => PageResource::getUrl('index'),
            ],
        ];
    }

    public function getProgress(): int
    {
        $items = $this->getItems();
        $done = collect($items)->where('done', true)->count();

        return (int) round(($done / max(count($items), 1)) * 100);
    }
}
