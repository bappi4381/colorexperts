<?php

use App\Models\Division;
use App\Services\SettingsService;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('sets and gets global settings', function () {
    $settings = app(SettingsService::class);

    $settings->set('company_name', 'Color Experts');

    expect($settings->get('company_name'))->toBe('Color Experts')
        ->and($settings->get('missing', 'fallback'))->toBe('fallback');
});

it('prefers division overrides over global settings', function () {
    $this->seed(DivisionSeeder::class);

    $settings = app(SettingsService::class);
    $video = Division::video();

    $settings->set('header_text', 'Global header');
    $settings->set('header_text', 'Video header', $video);

    expect($settings->get('header_text'))->toBe('Global header')
        ->and($settings->get('header_text', null, $video))->toBe('Video header')
        ->and($settings->get('header_text', null, Division::image()))->toBe('Global header')
        ->and($settings->all($video)['header_text'])->toBe('Video header');
});
