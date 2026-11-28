<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\Division;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['role']);

        return $data;
    }

    protected function afterSave(): void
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
