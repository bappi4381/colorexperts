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
            'contact_phone_usa' => '+1 757 540-5884 (Toll Free)',
            'contact_phone_uae' => '+97150-2036-939',
            'contact_email' => 'info@colorexpertsbd.com',
            'company_name' => 'Color Experts',
            'pay_to_name' => 'Color Experts International, Inc',
            'address' => '358 Foxridge Dr Sw, Leesburg, Virginia 20175, United States',
            'registration_lines' => '',
            'phones' => [
                ['label' => 'USA', 'number' => '+1 757 540-5884 (Toll Free)'],
                ['label' => 'UAE', 'number' => '+97150-2036-939'],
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
            'wetransfer_url' => 'https://wetransfer.com/',
            'ftp_software_url' => 'https://filezilla-project.org/download.php?type=client',
            'upload_information' => "Upload your project files through WeTransfer for a quick handoff, or request an FTP account when you need ongoing transfers.\n\nPlease include your Job ID in the WeTransfer message when you have one. For very large packages, FTP is usually the better option.",
        ];

        foreach ($defaults as $key => $value) {
            $settings->set($key, $value);
        }
    }
}
