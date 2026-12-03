<?php

namespace App\Console\Commands;

use App\Enums\PageStatus;
use App\Filament\Resources\PageResource;
use App\Models\Page;
use Filament\Facades\Filament;
use Illuminate\Console\Command;

class ContentPlaceholdersCommand extends Command
{
    protected $signature = 'content:placeholders';

    protected $description = 'List published pages that still contain placeholder copy';

    public function handle(): int
    {
        $pages = Page::query()
            ->with('division')
            ->where('status', PageStatus::Published)
            ->orderBy('division_id')
            ->orderBy('slug')
            ->get()
            ->filter(fn (Page $page): bool => $page->containsPlaceholderMarker());

        if ($pages->isEmpty()) {
            $this->info('No placeholder pages found.');

            return self::SUCCESS;
        }

        $grouped = $pages->groupBy(fn (Page $page): string => $page->division?->name ?? 'Unknown');

        foreach ($grouped as $divisionName => $divisionPages) {
            $this->newLine();
            $this->line('<fg=cyan>'.$divisionName.'</>');

            foreach ($divisionPages as $page) {
                $editUrl = $this->editUrl($page);
                $this->line(sprintf(
                    '  - %s (%s)%s',
                    $page->slug,
                    $page->title,
                    $editUrl ? ' → '.$editUrl : '',
                ));
            }
        }

        $this->newLine();
        $this->error(sprintf('Found %d page(s) with placeholder content.', $pages->count()));

        return self::FAILURE;
    }

    private function editUrl(Page $page): ?string
    {
        try {
            if (! Filament::getCurrentPanel()) {
                Filament::setCurrentPanel(Filament::getPanel('admin'));
            }

            return PageResource::getUrl('edit', ['record' => $page]);
        } catch (\Throwable) {
            return null;
        }
    }
}
