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

class ContactForm extends Component
{
    #[Locked]
    public int $divisionId;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $subject = '';

    public string $message = '';

    public string $website_url = '';

    public bool $submitted = false;

    public function mount(Division $division): void
    {
        $this->divisionId = $division->id;
    }

    public function submit(): void
    {
        if (filled($this->website_url)) {
            return;
        }

        $rateKey = 'contact-submit:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many submissions. Please try again later.',
            ]);
        }

        RateLimiter::hit($rateKey, 60);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $division = Division::query()->findOrFail($this->divisionId);

        $contactMessage = ContactMessage::query()->create([
            'division_id' => $division->id,
            'type' => ContactMessageType::Contact,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
            'subject' => $this->subject ?: null,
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
        $this->reset('name', 'email', 'phone', 'subject', 'message', 'website_url');
    }

    public function render()
    {
        return view('livewire.contact-form', [
            'division' => Division::query()->findOrFail($this->divisionId),
        ]);
    }
}
