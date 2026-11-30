<?php

namespace App\Console\Commands;

use App\Enums\QuoteStatus;
use App\Models\QuoteRequest;
use Illuminate\Console\Command;

class CleanupClosedQuoteAttachmentsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'quote:cleanup-attachments {--days=90 : Delete attachments on paid/rejected quotes older than this many days}';

    /**
     * @var string
     */
    protected $description = 'Delete media attachments for closed quote requests past the retention window';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $quotes = QuoteRequest::query()
            ->whereIn('status', [QuoteStatus::Paid, QuoteStatus::Rejected])
            ->where('updated_at', '<=', $cutoff)
            ->with('media')
            ->get();

        $deleted = 0;

        foreach ($quotes as $quote) {
            $media = $quote->getMedia('attachments');

            foreach ($media as $item) {
                $item->delete();
                $deleted++;
            }
        }

        $this->info("Deleted {$deleted} attachment(s) from closed quotes older than {$days} day(s).");

        return self::SUCCESS;
    }
}
