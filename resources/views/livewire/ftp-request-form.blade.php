<x-form-card title="Request for FTP account" :success="$submitted">
    @if ($submitted)
        <x-slot:successBanner>
            <h2 class="text-2xl font-bold tracking-tight text-ink">Request received</h2>
            <p class="mt-3 text-ink-soft">We will send FTP account details after reviewing your request.</p>
        </x-slot:successBanner>
    @else
        <form wire:submit="submit" class="space-y-5">
            <div class="sr-only" aria-hidden="true">
                <label for="ftp-website-url">Website</label>
                <input id="ftp-website-url" type="text" tabindex="-1" autocomplete="off" wire:model="website_url">
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ink" for="ftp-name">Full name *</label>
                <input id="ftp-name" type="text" class="ce-input" wire:model="name" autocomplete="name">
                @error('name') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ink" for="ftp-email">Email *</label>
                <input id="ftp-email" type="email" class="ce-input" wire:model="email" autocomplete="email">
                @error('email') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="ftp-company">Company</label>
                    <input id="ftp-company" type="text" class="ce-input" wire:model="company" autocomplete="organization">
                    @error('company') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="ftp-job-id">Job ID</label>
                    <input id="ftp-job-id" type="text" class="ce-input" wire:model="job_id" placeholder="Optional">
                    @error('job_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-ink" for="ftp-message">Message *</label>
                <textarea id="ftp-message" class="ce-input" rows="4" wire:model="message"></textarea>
                @error('message') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="ce-btn-primary px-6" wire:loading.attr="disabled">
                Request FTP account
            </button>
        </form>
    @endif
</x-form-card>
