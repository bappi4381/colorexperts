<?php

namespace App\Livewire;

use App\Enums\ContactMessageStatus;
use App\Enums\ContactMessageType;
use App\Mail\ContactMessageSubmittedNotification;
use App\Models\ContactMessage;
use App\Models\Division;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FtpRequestForm extends Component
{
    #[Locked]
    public int $divisionId;

    public string $name = '';

    public string $email = '';

    public string $company = '';

    public string $job_id = '';

    public string $message = '';

    public string $website_url = '';

    public bool $submitted = false;

    public function mount(Division $division): void
    {
        abort_unless($division->has_payment, 404);

        $this->divisionId = $division->id;
    }

    public function submit(): void
    {
        if (filled($this->website_url)) {
            return;
        }

        $rateKey = 'ftp-request:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many submissions. Please try again later.',
            ]);
        }

        RateLimiter::hit($rateKey, 60);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'job_id' => ['nullable', 'string', 'max:64'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $division = Division::query()->findOrFail($this->divisionId);

        abort_unless($division->has_payment, 404);

        $contactMessage = ContactMessage::query()->create([
            'division_id' => $division->id,
            'type' => ContactMessageType::FtpRequest,
            'name' => $this->name,
            'email' => $this->email,
            'company' => $this->company ?: null,
            'job_id' => $this->job_id !== '' ? strtoupper(trim($this->job_id)) : null,
            'subject' => 'FTP account request',
            'message' => $this->message,
            'status' => ContactMessageStatus::New,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $adminEmail = config('contact.notification_email');

        if (is_string($adminEmail) && $adminEmail !== '') {
            Mail::to($adminEmail)->send(new ContactMessageSubmittedNotification($contactMessage));
        }

        $this->submitted = true;
        $this->reset('name', 'email', 'company', 'job_id', 'message', 'website_url');
    }

    public function render()
    {
        return view('livewire.ftp-request-form', [
            'division' => Division::query()->findOrFail($this->divisionId),
        ]);
    }
}
