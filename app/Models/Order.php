<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToDivision;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $year = now()->format('Y');

        do {
            $suffix = '';

            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $jobId = 'CE-'.$year.'-'.$suffix;
        } while (static::query()->where('job_id', $jobId)->exists());

        return $jobId;
    }

    public static function maskClientName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];

        return collect($parts)
            ->filter(fn (string $part): bool => $part !== '')
            ->map(function (string $part): string {
                $first = mb_substr($part, 0, 1);

                return $first === '' ? '' : $first.'***';
            })
            ->filter()
            ->implode(' ');
    }
}
