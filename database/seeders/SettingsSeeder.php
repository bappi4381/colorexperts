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
            'pay_to_name' => 'Color Experts International, Inc',
            'address' => '358 Foxridge Dr Sw, Leesburg, Virginia 20175, United States',
            'registration_lines' => '',
            'phones' => [
                ['label' => 'Main', 'number' => '+97150-2036-939'],
            ],
            'emails' => [
                ['label' => 'Main', 'email' => 'info@colorexpertsbd.com'],
            ],
            'social' => [],
            'header_text' => '',
            'footer_text' => 'Color Experts International, Inc. is a photo manipulation and graphic design service provider with more than 30 years of experience in the image editing industry.',
            'scripts_head' => '',
            'scripts_body' => '',
            'quote_reply_minutes' => '30',
        ];

        foreach ($defaults as $key => $value) {
            $settings->set($key, $value);
        }
    }
}
