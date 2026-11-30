<x-form-card title="Contact us" :success="$submitted">
    @if ($submitted)
        <x-slot:successBanner>
            <h2 class="text-2xl font-bold tracking-tight text-ink">Thank you</h2>
            <p class="mt-3 text-ink-soft">Your message was sent. We will get back to you soon.</p>
        </x-slot:successBanner>
    @else
        <form wire:submit="submit" class="space-y-5">
            <div class="sr-only" aria-hidden="true">
                <label for="contact-website-url">Website</label>
                <input id="contact-website-url" type="text" tabindex="-1" autocomplete="off" wire:model="website_url">
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ink" for="contact-division">Division</label>
                <input id="contact-division" type="text" class="ce-input bg-paper" value="{{ $division->name }}" readonly>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ink" for="contact-name">Full name *</label>
                <input id="contact-name" type="text" class="ce-input" wire:model="name" autocomplete="name">
                @error('name') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="contact-email">Email *</label>
                    <input id="contact-email" type="email" class="ce-input" wire:model="email" autocomplete="email">
                    @error('email') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="contact-phone">Phone</label>
                    <input id="contact-phone" type="text" class="ce-input" wire:model="phone" autocomplete="tel">
                    @error('phone') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ink" for="contact-subject">Subject</label>
                <input id="contact-subject" type="text" class="ce-input" wire:model="subject">
                @error('subject') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ink" for="contact-message">Message *</label>
                <textarea id="contact-message" class="ce-input" rows="5" wire:model="message"></textarea>
                @error('message') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="ce-btn-primary px-6" wire:loading.attr="disabled">
                Send message
            </button>
        </form>
    @endif
</x-form-card>
