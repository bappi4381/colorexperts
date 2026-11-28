<?php

namespace Database\Seeders;

use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $scopes = [
            null,
            ...Division::query()->orderBy('sort_order')->get()->all(),
        ];

        foreach ($scopes as $division) {
            $label = $division instanceof Division ? $division->name : 'Shared';

            foreach (MenuLocation::cases() as $location) {
                Menu::query()->updateOrCreate(
                    [
                        'division_id' => $division?->id,
                        'location' => $location->value,
                    ],
                    [
                        'name' => sprintf('%s %s', $label, $location->name),
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
