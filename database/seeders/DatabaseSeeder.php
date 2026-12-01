<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DivisionSeeder::class,
            UserSeeder::class,
            SettingsSeeder::class,
            PageSeeder::class,
            PricingSeeder::class,
            MenuPagesSeeder::class,
            MenuSeeder::class,
        ]);
    }
}
