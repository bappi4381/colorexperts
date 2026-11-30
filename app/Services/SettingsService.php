<?php

namespace App\Services;

use App\Models\Division;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const CACHE_TTL_SECONDS = 3600;

    public function get(string $key, mixed $default = null, ?Division $division = null): mixed
    {
        if ($division !== null) {
            $divisionValue = $this->remember($key, $division->id, function () use ($key, $division) {
                return Setting::query()
                    ->where('key', $key)
                    ->where('division_id', $division->id)
                    ->value('value');
            });

            if ($divisionValue !== null) {
                return $divisionValue;
            }
        }

        $globalValue = $this->remember($key, null, function () use ($key) {
            return Setting::query()
                ->where('key', $key)
                ->whereNull('division_id')
                ->value('value');
        });

        return $globalValue ?? $default;
    }

    public function set(string $key, mixed $value, ?Division $division = null): Setting
    {
        $setting = Setting::query()->updateOrCreate(
            [
                'key' => $key,
                'division_id' => $division?->id,
            ],
            [
                'value' => $value,
            ],
        );

        $this->forget($key, $division?->id);

        return $setting;
    }

    public function primaryPhone(?Division $division = null): ?string
    {
        $phones = $this->get('phones', [], $division);

        if (! is_array($phones) || $phones === []) {
            return null;
        }

        $first = $phones[0] ?? null;

        if (is_array($first) && filled($first['number'] ?? null)) {
            return (string) $first['number'];
        }

        return null;
    }

    public function primaryEmail(?Division $division = null): ?string
    {
        $emails = $this->get('emails', [], $division);

        if (! is_array($emails) || $emails === []) {
            return null;
        }

        $first = $emails[0] ?? null;

        if (is_array($first) && filled($first['email'] ?? null)) {
            return (string) $first['email'];
        }

        return null;
    }

    public function address(?Division $division = null): ?string
    {
        $address = $this->get('address', null, $division);

        return filled($address) ? (string) $address : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(?Division $division = null): array
    {
        $cacheKey = $this->allCacheKey($division?->id);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($division) {
            $globals = Setting::query()
                ->whereNull('division_id')
                ->get()
                ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->value])
                ->all();

            if ($division === null) {
                return $globals;
            }

            $overrides = Setting::query()
                ->where('division_id', $division->id)
                ->get()
                ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->value])
                ->all();

            return array_merge($globals, $overrides);
        });
    }

    private function remember(string $key, ?int $divisionId, callable $callback): mixed
    {
        return Cache::remember(
            $this->cacheKey($key, $divisionId),
            self::CACHE_TTL_SECONDS,
            $callback,
        );
    }

    private function forget(string $key, ?int $divisionId): void
    {
        Cache::forget($this->cacheKey($key, $divisionId));
        Cache::forget($this->allCacheKey($divisionId));
        Cache::forget($this->allCacheKey(null));
    }

    private function cacheKey(string $key, ?int $divisionId): string
    {
        return sprintf('settings.%s.%s', $divisionId ?? 'global', $key);
    }

    private function allCacheKey(?int $divisionId): string
    {
        return sprintf('settings.%s.__all__', $divisionId ?? 'global');
    }
}
