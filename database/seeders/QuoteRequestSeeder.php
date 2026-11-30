<?php

namespace Database\Seeders;

use App\Enums\QuoteStatus;
use App\Models\Division;
use App\Models\QuoteRequest;
use Illuminate\Database\Seeder;

class QuoteRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $image = Division::image();
        $video = Division::video();

        if ($image) {
            QuoteRequest::factory()->forDivision($image)->create([
                'name' => 'Sample Image Client',
                'email' => 'sample-image@example.com',
                'service' => 'Clipping Path',
                'instructions' => '[Seeder] Sample image quote request.',
                'status' => QuoteStatus::New,
                'details' => ['return_file_type' => 'PNG'],
            ]);
        }

        if ($video) {
            QuoteRequest::factory()->forDivision($video)->create([
                'name' => 'Sample Video Client',
                'email' => 'sample-video@example.com',
                'instructions' => '[Seeder] Sample video quote request.',
                'status' => QuoteStatus::New,
                'details' => [
                    'services' => ['Video Color Grading', 'Audio Enhancement'],
                ],
            ]);
        }
    }
}
