<?php

namespace App\Blocks;

use App\Blocks\Concerns\HasSectionSettings;
use Filament\Forms\Components\Component;

abstract class Block
{
    use HasSectionSettings;

    abstract public function type(): string;

    abstract public function label(): string;

    abstract public function icon(): string;

    abstract public function description(): string;

    /**
     * @return array<string, mixed>
     */
    abstract public function defaultData(): array;

    /**
     * @return array<Component>
     */
    abstract public function schema(): array;

    abstract public function view(): string;

    /**
     * @param  array<string, mixed>  $data
     */
    public function isHidden(array $data): bool
    {
        return (bool) ($data['hidden'] ?? false);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function withSectionDefaults(array $data): array
    {
        return array_merge($this->sectionSettingsDefaults(), $data);
    }
}
