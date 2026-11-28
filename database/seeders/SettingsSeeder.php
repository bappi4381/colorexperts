<?php

namespace Database\Seeders;

use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /** @var SettingsService $settings */
        $settings = app(SettingsService::class);

        $defaults = [
            'company_name' => 'Color Experts',
            'address' => '',
            'registration_lines' => '',
            'phones' => [],
            'emails' => [],
            'social' => [],
            'header_text' => '',
            'footer_text' => '',
            'scripts_head' => '',
            'scripts_body' => '',
        ];

        foreach ($defaults as $key => $value) {
            $settings->set($key, $value);
        }
    }
}
