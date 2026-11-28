<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\Division;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        unset($data['role']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $role = $this->form->getRawState()['role'] ?? null;

        if (filled($role)) {
            $this->record->syncRoles([$role]);
        }

        if ($role === 'Super Admin') {
            $this->record->divisions()->sync(Division::query()->pluck('id'));
        }
    }
}
