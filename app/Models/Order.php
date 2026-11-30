<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToDivision;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use BelongsToDivision;

    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'job_id',
        'quote_request_id',
        'division_id',
        'client_name',
        'client_email',
        'amount',
        'currency',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => OrderStatus::class,
        ];
    }

    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPayable(): bool
    {
        return $this->status->isPayable();
    }

    public static function generateJobId(): string
    {
        return DB::transaction(function (): string {
            $year = now()->format('Y');
            $prefix = 'CE-'.$year.'-';

            $latest = static::query()
                ->where('job_id', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('job_id')
                ->value('job_id');

            $sequence = 1;

            if (is_string($latest) && preg_match('/CE-\d{4}-(\d+)$/', $latest, $matches) === 1) {
                $sequence = ((int) $matches[1]) + 1;
            }

            return $prefix.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
        });
    }
}
