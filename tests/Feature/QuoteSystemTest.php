<?php

use App\Blocks\BlockRegistry;
use App\Livewire\QuoteForm;
use App\Mail\QuoteRequestAutoReply;
use App\Mail\QuoteRequestSubmittedNotification;
use App\Models\Division;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Services\QuoteUploadService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Config::set('quote.notification_email', 'quotes@example.com');
});

it('creates an image quote request and queues notification mail', function () {
    Mail::fake();

    $image = Division::image();
    $uploads = app(QuoteUploadService::class);
    $chunk = UploadedFile::fake()->createWithContent('chunk.jpg', 'hello-world!');
    $session = $uploads->init($image, 'sample.jpg', $chunk->getSize());
    $uploads->appendChunk($session['uuid'], 0, 1, $chunk);

    Livewire::test(QuoteForm::class, ['division' => $image])
        ->set('uploadUuids', [$session['uuid']])
        ->set('name', 'Ada Lovelace')
        ->set('email', 'ada@example.com')
        ->set('phone', '555-0100')
        ->set('website', 'https://example.com')
        ->set('return_file_type', 'PNG')
        ->set('instructions', 'Please clean the background.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true);

    $quote = QuoteRequest::query()->where('email', 'ada@example.com')->first();

    expect($quote)->not->toBeNull()
        ->and($quote->division_id)->toBe($image->id)
        ->and($quote->details['return_file_type'] ?? null)->toBe('PNG')
        ->and($quote->getMedia('attachments'))->toHaveCount(1);

    Mail::assertQueued(QuoteRequestSubmittedNotification::class);
    Mail::assertQueued(QuoteRequestAutoReply::class);
});

it('blocks video next step until uploads exist and requires looking for options', function () {
    $video = Division::video();

    Livewire::test(QuoteForm::class, ['division' => $video])
        ->call('nextStep')
        ->assertHasErrors(['uploadUuids'])
        ->assertSet('step', 1);

    $uploads = app(QuoteUploadService::class);
    $chunk = UploadedFile::fake()->createWithContent('chunk.mp4', 'videodata');
    $session = $uploads->init($video, 'clip.mp4', $chunk->getSize());
    $uploads->appendChunk($session['uuid'], 0, 1, $chunk);

    Livewire::test(QuoteForm::class, ['division' => $video])
        ->set('uploadUuids', [$session['uuid']])
        ->call('nextStep')
        ->assertHasNoErrors()
        ->assertSet('step', 2)
        ->set('name', 'Video Client')
        ->set('email', 'video@example.com')
        ->set('instructions', 'Please grade this clip.')
        ->set('looking_for', [])
        ->call('submit')
        ->assertHasErrors(['looking_for']);
});

it('returns 404 for the it quote page', function () {
    $this->get('/it/get-a-quote')->assertNotFound();
    $this->get('/get-a-quote')->assertOk();
    $this->get('/video/get-a-quote')->assertOk();
});

it('rejects disallowed upload extensions', function () {
    $image = Division::image();
    $uploads = app(QuoteUploadService::class);

    expect(fn () => $uploads->init($image, 'malware.exe', 100))
        ->toThrow(HttpException::class);
});

it('rejects honeypot quote submissions without creating a record', function () {
    Mail::fake();

    $image = Division::image();
    $before = QuoteRequest::query()->count();

    Livewire::test(QuoteForm::class, ['division' => $image])
        ->set('website_url', 'http://spam.test')
        ->set('name', 'Bot')
        ->set('email', 'bot@example.com')
        ->set('instructions', 'spam')
        ->set('uploadUuids', [(string) Str::uuid()])
        ->call('submit')
        ->assertSet('submitted', false);

    expect(QuoteRequest::query()->count())->toBe($before);
    Mail::assertNothingQueued();
});

it('assembles chunked uploads into the original payload', function () {
    Config::set('quote.chunk_size_mb', 1);

    $image = Division::image();
    $uploads = app(QuoteUploadService::class);
    $payload = str_repeat('A', (1024 * 1024) + 2048); // > 1MB => 2 chunks
    $mid = (int) floor(strlen($payload) / 2);
    $part1 = UploadedFile::fake()->createWithContent('c0.zip', substr($payload, 0, $mid));
    $part2 = UploadedFile::fake()->createWithContent('c1.zip', substr($payload, $mid));
    $session = $uploads->init($image, 'big.zip', strlen($payload));

    $uploads->appendChunk($session['uuid'], 0, 2, $part1);
    $meta = $uploads->appendChunk($session['uuid'], 1, 2, $part2);

    expect($meta['completed'])->toBeTrue()
        ->and(file_get_contents($uploads->assembledPath($session['uuid'])))->toBe($payload);

    $uploads->forget($session['uuid']);
});

it('hides the quote form block on it pages and shows it on image pages', function () {
    $image = Division::image();
    $it = Division::it();
    $block = app(BlockRegistry::class)->get('quote_form');

    expect($block->isHidden(['_division' => $it]))->toBeTrue()
        ->and($block->isHidden(['_division' => $image]))->toBeFalse();
});

it('rejects chunk uploads with the wrong total chunk count', function () {
    $image = Division::image();
    $uploads = app(QuoteUploadService::class);
    $session = $uploads->init($image, 'photo.jpg', 12 * 1024 * 1024);
    $chunk = UploadedFile::fake()->createWithContent('c0.jpg', str_repeat('a', 1024));

    expect(fn () => $uploads->appendChunk($session['uuid'], 0, 1, $chunk))
        ->toThrow(HttpException::class);
});

it('rejects chunks larger than the configured chunk size', function () {
    Config::set('quote.chunk_size_mb', 1);

    $image = Division::image();
    $uploads = app(QuoteUploadService::class);
    $session = $uploads->init($image, 'photo.jpg', 2 * 1024 * 1024);
    $oversized = UploadedFile::fake()->createWithContent('c0.jpg', str_repeat('b', (1 * 1024 * 1024) + 70_000));

    expect(fn () => $uploads->appendChunk($session['uuid'], 0, 2, $oversized))
        ->toThrow(HttpException::class);
});

it('rejects chunks that push received bytes past the declared size', function () {
    Config::set('quote.chunk_size_mb', 1);

    $image = Division::image();
    $uploads = app(QuoteUploadService::class);
    $session = $uploads->init($image, 'photo.jpg', 1500);
    $tooLarge = UploadedFile::fake()->createWithContent('c0.jpg', str_repeat('c', 1600));

    expect(fn () => $uploads->appendChunk($session['uuid'], 0, 1, $tooLarge))
        ->toThrow(HttpException::class);
});

it('keeps quote attachments on the private disk and blocks public access', function () {
    $image = Division::image();
    $quote = QuoteRequest::factory()->forDivision($image)->create();
    $quote
        ->addMedia(UploadedFile::fake()->createWithContent('brief.zip', 'secret-bytes'))
        ->toMediaCollection('attachments');

    $media = $quote->fresh()->getFirstMedia('attachments');

    $normalizedPath = str_replace('\\', '/', $media->getPath());
    $privateRoot = str_replace('\\', '/', storage_path('app/private'));

    expect($media)->not->toBeNull()
        ->and($media->disk)->toBe('private')
        ->and($normalizedPath)->toContain($privateRoot);

    $this->get('/storage/'.$media->id.'/'.$media->file_name)->assertNotFound();
    $this->get(route('admin.quote-attachments.download', [
        'quoteRequest' => $quote,
        'media' => $media,
    ]))->assertRedirect('/admin/login');

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.quote-attachments.download', [
            'quoteRequest' => $quote,
            'media' => $media,
        ]))
        ->assertOk();
});

it('uses separate rate limiters for quote upload init and chunk routes', function () {
    $image = Division::image();
    $payload = str_repeat('x', 2048);

    $init = $this->postJson(route('quote.uploads.init'), [
        'division_id' => $image->id,
        'filename' => 'sample.jpg',
        'size' => strlen($payload),
    ]);

    $init->assertOk();

    $uuid = $init->json('uuid');
    $chunk = UploadedFile::fake()->createWithContent('chunk.jpg', $payload);

    $this->post(route('quote.uploads.chunk', ['uuid' => $uuid]), [
        'chunk_index' => 0,
        'total_chunks' => 1,
        'chunk' => $chunk,
    ], [
        'Accept' => 'application/json',
    ])->assertOk();
});
