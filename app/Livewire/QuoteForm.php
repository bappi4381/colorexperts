<?php

namespace App\Livewire;

use App\Mail\QuoteRequestAutoReply;
use App\Mail\QuoteRequestSubmittedNotification;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingPlan;
use App\Models\QuoteRequest;
use App\Services\QuoteUploadService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class QuoteForm extends Component
{
    #[Locked]
    public int $divisionId;

    public int $step = 1;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $website = '';

    public string $service = '';

    public string $return_file_type = '';

    public string $instructions = '';

    /** @var list<string> */
    public array $looking_for = [];

    /** @var list<string> */
    public array $uploadUuids = [];

    public string $website_url = '';

    public bool $submitted = false;

    public function mount(Division $division): void
    {
        abort_unless($division->has_quote, 404);

        $this->divisionId = $division->id;

        $serviceSlug = request()->query('service');
        if (is_string($serviceSlug) && filled($serviceSlug)) {
            $page = Page::query()
                ->where('division_id', $division->id)
                ->where('slug', $serviceSlug)
                ->first();

            if ($page !== null) {
                $title = $page->title;
                $lookingOptions = $this->lookingForOptions($division);

                if (in_array($title, $lookingOptions, true)) {
                    $this->looking_for = [$title];
                }

                $serviceOptions = $this->serviceOptions($division);
                if (in_array($title, $serviceOptions, true)) {
                    $this->service = $title;
                }
            }
        }
    }

    public function nextStep(): void
    {
        $this->validate($this->rulesForStep($this->step));
        $this->step = min($this->step + 1, $this->totalSteps());
    }

    public function previousStep(): void
    {
        $this->step = max($this->step - 1, 1);
        $this->resetValidation();
    }

    public function syncUploads(array $uuids): void
    {
        $this->uploadUuids = collect($uuids)
            ->filter(fn ($uuid): bool => is_string($uuid) && str($uuid)->isUuid())
            ->values()
            ->all();
    }

    public function submit(QuoteUploadService $uploads): void
    {
        if (filled($this->website_url)) {
            return;
        }

        $rateKey = 'quote-submit:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many quote submissions. Please try again later.',
            ]);
        }

        RateLimiter::hit($rateKey, 60);

        $this->validate($this->rulesForStep($this->step));

        if ($this->totalSteps() > 1 && $this->step < $this->totalSteps()) {
            throw ValidationException::withMessages([
                'step' => 'Please complete all steps before submitting.',
            ]);
        }

        $division = $this->division();
        $uploads->assertDivisionAllowsQuotes($division);

        if ($this->fieldRequired('uploads') && $this->uploadUuids === []) {
            throw ValidationException::withMessages([
                'uploadUuids' => 'Please upload at least one file.',
            ]);
        }

        if (count($this->uploadUuids) > $uploads->maxFiles($division)) {
            throw ValidationException::withMessages([
                'uploadUuids' => 'Too many files uploaded.',
            ]);
        }

        try {
            $quote = DB::transaction(function () use ($uploads, $division): QuoteRequest {
                $details = $this->detailsPayload();

                $quote = QuoteRequest::query()->create([
                    'division_id' => $division->id,
                    'name' => $this->name,
                    'email' => $this->email,
                    'phone' => filled($this->phone) ? $this->phone : null,
                    'website' => filled($this->website) ? $this->website : null,
                    'service' => filled($this->service) ? $this->service : null,
                    'instructions' => $this->instructions,
                    'details' => $details === [] ? null : $details,
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);

                if ($this->uploadUuids !== []) {
                    $uploads->attachCompletedUploads($quote, $this->uploadUuids);
                }

                return $quote;
            });
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'uploadUuids' => $e->getMessage() ?: 'Unable to save your quote request.',
            ]);
        }

        $this->sendMails($quote);
        $this->submitted = true;
        $this->uploadUuids = [];
    }

    public function render(SettingsService $settings)
    {
        $division = $this->division();

        return view('livewire.quote-form', [
            'division' => $division,
            'totalSteps' => $this->totalSteps(),
            'serviceOptions' => $this->serviceOptions($division),
            'lookingForOptions' => $this->lookingForOptions($division),
            'replyMinutes' => (string) $settings->get('quote_reply_minutes', '30', $division),
            'maxFiles' => app(QuoteUploadService::class)->maxFiles($division),
            'maxFileMb' => app(QuoteUploadService::class)->maxFileMb($division),
            'chunkSizeMb' => (int) config('quote.chunk_size_mb', 5),
            'allowedExtensions' => app(QuoteUploadService::class)->allowedExtensions(),
            'termsUrl' => $this->contentUrl($division, 'terms'),
            'privacyUrl' => $this->contentUrl($division, 'privacy-policy'),
        ]);
    }

    private function division(): Division
    {
        return Division::query()->findOrFail($this->divisionId);
    }

    private function totalSteps(): int
    {
        $division = $this->division();

        return (int) config('quote.divisions.'.$division->slug.'.steps', 1);
    }

    /**
     * @return array<string, mixed>
     */
    private function rulesForStep(int $step): array
    {
        $division = $this->division();
        $fields = config('quote.divisions.'.$division->slug.'.fields', []);
        $rules = [];

        foreach ($fields as $field) {
            if ((int) ($field['step'] ?? 1) !== $step) {
                continue;
            }

            $name = (string) ($field['name'] ?? '');

            if ($name === '' || $name === 'uploads') {
                if ($name === 'uploads' && ($field['required'] ?? false)) {
                    $rules['uploadUuids'] = ['array', 'min:1'];
                }

                continue;
            }

            if ($name === 'looking_for') {
                $options = $this->lookingForOptions($division);
                $rules['looking_for'] = array_values(array_filter([
                    ($field['required'] ?? false) ? 'required' : 'nullable',
                    'array',
                    ($field['required'] ?? false) ? 'min:1' : null,
                ]));
                $rules['looking_for.*'] = ['string', Rule::in($options)];

                continue;
            }

            $rule = [];

            if ($field['required'] ?? false) {
                $rule[] = 'required';
            } else {
                $rule[] = 'nullable';
            }

            $rule[] = match ($field['type'] ?? 'text') {
                'email' => 'email',
                'url' => 'url',
                'textarea' => 'string',
                default => 'string',
            };

            $rule[] = 'max:'.(($field['type'] ?? '') === 'textarea' ? '5000' : '255');

            if (($field['type'] ?? '') === 'pricing_plans') {
                $rule[] = Rule::in($this->serviceOptions($division));
            }

            $rules[$name] = $rule;
        }

        return $rules;
    }

    private function fieldRequired(string $name): bool
    {
        $division = $this->division();
        $fields = config('quote.divisions.'.$division->slug.'.fields', []);

        foreach ($fields as $field) {
            if (($field['name'] ?? null) === $name) {
                return (bool) ($field['required'] ?? false);
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function detailsPayload(): array
    {
        $division = $this->division();
        $details = [];

        if ($division->isImage() && filled($this->return_file_type)) {
            $details['return_file_type'] = $this->return_file_type;
        }

        if ($division->isVideo()) {
            $details['services'] = array_values($this->looking_for);
        }

        return $details;
    }

    /**
     * @return list<string>
     */
    private function serviceOptions(Division $division): array
    {
        if (! $division->isImage()) {
            return [];
        }

        return PricingPlan::query()
            ->where('division_id', $division->id)
            ->active()
            ->with('page')
            ->get()
            ->map(fn (PricingPlan $plan): string => $plan->title())
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function lookingForOptions(Division $division): array
    {
        $fields = config('quote.divisions.'.$division->slug.'.fields', []);

        foreach ($fields as $field) {
            if (($field['name'] ?? null) === 'looking_for') {
                return array_values($field['options'] ?? []);
            }
        }

        return [];
    }

    private function contentUrl(Division $division, string $slugSuffix): string
    {
        $prefix = $division->url_prefix;

        if (blank($prefix)) {
            return '/'.$slugSuffix;
        }

        return '/'.$prefix.'-'.$slugSuffix;
    }

    private function sendMails(QuoteRequest $quote): void
    {
        $quote->loadMissing('division');

        $notify = config('quote.notification_email');

        if (filled($notify)) {
            Mail::to($notify)->queue(new QuoteRequestSubmittedNotification($quote));
        }

        Mail::to($quote->email)->queue(new QuoteRequestAutoReply($quote));
    }
}
