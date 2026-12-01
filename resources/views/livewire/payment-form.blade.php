<x-form-card title="Pay an invoice">
    <form wire:submit="{{ $lookedUp ? 'pay' : 'lookup' }}" class="space-y-5">
        <div class="sr-only" aria-hidden="true">
            <label for="payment-website-url">Website</label>
            <input id="payment-website-url" type="text" tabindex="-1" autocomplete="off" wire:model="website_url">
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-ink" for="payment-pay-to">Pay To</label>
            <input
                id="payment-pay-to"
                type="text"
                class="ce-input bg-paper"
                value="{{ $payTo }}"
                readonly
            >
        </div>

        <div>
            <label class="mb-2 block text-sm font-semibold text-ink" for="payment-job-id">Job ID *</label>
            <input
                id="payment-job-id"
                type="text"
                class="ce-input"
                wire:model="job_id"
                @disabled($lookedUp)
                autocomplete="off"
                placeholder="CE-2026-7K3F9Q"
            >
            @error('job_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @if ($lookedUp)
            <div class="rounded-lg border border-line bg-paper px-4 py-4">
                <p class="text-sm text-ink-soft">Amount due</p>
                <p class="mt-1 text-2xl font-bold tracking-tight text-ink">
                    {{ $currencyDisplay }} {{ $amountDisplay }}
                </p>
                @if (filled($clientNameDisplay))
                    <p class="mt-2 text-sm text-ink-soft">Invoice for {{ $clientNameDisplay }}</p>
                @endif
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            @if ($lookedUp)
                <button type="submit" class="ce-btn-primary px-6" wire:loading.attr="disabled">
                    Pay with PayPal
                </button>
                <button type="button" class="ce-btn-outline px-5" wire:click="resetLookup">
                    Change Job ID
                </button>
            @else
                <button type="submit" class="ce-btn-primary px-6" wire:loading.attr="disabled">
                    Look up invoice
                </button>
            @endif
        </div>
    </form>
</x-form-card>
