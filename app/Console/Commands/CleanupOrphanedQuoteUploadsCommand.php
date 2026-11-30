<?php

namespace App\Console\Commands;

use App\Services\QuoteUploadService;
use Illuminate\Console\Command;

class CleanupOrphanedQuoteUploadsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'quote:cleanup-uploads {--hours=24 : Delete temp uploads older than this many hours}';

    /**
     * @var string
     */
    protected $description = 'Delete orphaned quote chunk upload directories older than the given age';

    public function handle(QuoteUploadService $uploads): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $deleted = $uploads->purgeOlderThanHours($hours);

        $this->info("Deleted {$deleted} orphaned quote upload folder(s) older than {$hours} hour(s).");

        return self::SUCCESS;
    }
}
