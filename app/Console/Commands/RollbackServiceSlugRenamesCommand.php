<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\Redirect;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RollbackServiceSlugRenamesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'redirects:rollback-service-slugs {--dry-run : Show changes without writing}';

    /**
     * @var string
     */
    protected $description = 'Reverse Slice B image service slug renames and remove matching redirect rows';

    /**
     * @var array<string, string>
     */
    private array $slugMap = [
        'clipping-path-service' => 'clipping-path',
        'photoshop-shadow-creation' => 'photoshop-shadow',
        'ghost-mannequin-effects-photoshop' => 'ghost-mannequin-effect',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info('Rollback map (current → previous):');
        foreach ($this->slugMap as $current => $previous) {
            $this->line("  {$current} → {$previous}");
        }

        $this->newLine();
        $this->line('Equivalent SQL (MySQL):');
        foreach ($this->slugMap as $current => $previous) {
            $this->line("UPDATE pages SET slug='{$previous}' WHERE slug='{$current}';");
            $this->line("DELETE FROM redirects WHERE from_path='{$previous}';");
        }
        $this->newLine();

        if ($dryRun) {
            $this->warn('Dry run only — no changes written.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            foreach ($this->slugMap as $current => $previous) {
                Page::withTrashed()
                    ->where('slug', $current)
                    ->update(['slug' => $previous]);

                Redirect::query()
                    ->where('from_path', $previous)
                    ->delete();
            }
        });

        $this->info('Slug renames rolled back and redirect rows removed.');

        return self::SUCCESS;
    }
}
