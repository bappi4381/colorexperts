<?php

use App\Enums\ContactMessageType;
use App\Livewire\ContactForm;
use App\Livewire\FtpRequestForm;
use App\Mail\ContactMessageSubmittedNotification;
use App\Models\ContactMessage;
use App\Models\Division;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Config::set('contact.notification_email', 'contact@example.com');
});

it('creates a contact message and queues notification mail', function () {
    Mail::fake();

    $it = Division::it();

    Livewire::test(ContactForm::class, ['division' => $it])
        ->set('name', 'Pat Contact')
        ->set('email', 'pat@example.com')
        ->set('phone', '555-0199')
        ->set('subject', 'Website help')
        ->set('message', 'Please call me about a new site.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true);

    $message = ContactMessage::query()->where('email', 'pat@example.com')->first();

    expect($message)->not->toBeNull()
        ->and($message->division_id)->toBe($it->id)
        ->and($message->type)->toBe(ContactMessageType::Contact)
        ->and($message->subject)->toBe('Website help');

    Mail::assertQueued(ContactMessageSubmittedNotification::class);
});

it('rejects honeypot contact submissions without creating a record', function () {
    Mail::fake();

    $image = Division::image();
    $before = ContactMessage::query()->count();

    Livewire::test(ContactForm::class, ['division' => $image])
        ->set('website_url', 'http://spam.test')
        ->set('name', 'Bot')
        ->set('email', 'bot@example.com')
        ->set('message', 'spam')
        ->call('submit')
        ->assertSet('submitted', false);

    expect(ContactMessage::query()->count())->toBe($before);
    Mail::assertNothingQueued();
});

it('returns 404 for it upload files and 200 for image and video', function () {
    $this->get('/it/upload-files')->assertNotFound();
    $this->get('/upload-files')->assertOk()->assertSee('WeTransfer Upload', false);
    $this->get('/video/upload-files')->assertOk()->assertSee('Request for FTP account', false);
});

it('stores an ftp request with type ftp_request', function () {
    Mail::fake();

    $image = Division::image();

    Livewire::test(FtpRequestForm::class, ['division' => $image])
        ->set('name', 'Ftp User')
        ->set('email', 'ftp@example.com')
        ->set('company', 'Acme')
        ->set('job_id', 'ce-2026-00010')
        ->set('message', 'Need FTP for large files.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true);

    $message = ContactMessage::query()->where('email', 'ftp@example.com')->first();

    expect($message)->not->toBeNull()
        ->and($message->type)->toBe(ContactMessageType::FtpRequest)
        ->and($message->job_id)->toBe('CE-2026-00010')
        ->and($message->company)->toBe('Acme');

    Mail::assertQueued(ContactMessageSubmittedNotification::class);
});

it('renders contact pages for all divisions including it', function () {
    $this->get('/contact')->assertOk()->assertSee('Contact Us', false);
    $this->get('/video/contact')->assertOk();
    $this->get('/it/contact')->assertOk()->assertSee('Contact us', false);
});
