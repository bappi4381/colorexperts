@php
    $uploadNote = 'If you have raw footage or sample files, send a download link in the Instruction box or use the Upload page.';
@endphp

<div
    class="ce-form-card mx-auto w-full max-w-2xl rounded-lg border border-line bg-white p-6 shadow-sm md:p-8"
    data-quote-form
    data-division-id="{{ $division->id }}"
    data-chunk-url="{{ route('quote.uploads.chunk', ['uuid' => '__UUID__']) }}"
    data-init-url="{{ route('quote.uploads.init') }}"
    data-chunk-size-mb="{{ $chunkSizeMb }}"
    data-max-files="{{ $maxFiles }}"
    data-max-file-mb="{{ $maxFileMb }}"
    data-allowed-extensions="{{ implode(',', $allowedExtensions) }}"
    wire:ignore.self
>
    @if ($submitted)
        <div class="rounded-lg border border-line bg-paper px-5 py-6 text-center">
            <h2 class="text-2xl font-bold tracking-tight text-ink">Thank you</h2>
            <p class="mt-3 text-ink-soft">Your quote request was submitted. We will reply soon.</p>
        </div>
    @else
        @if ($totalSteps > 1)
            <ol class="mb-8 flex items-center gap-3" aria-label="Quote steps">
                @for ($i = 1; $i <= $totalSteps; $i++)
                    <li @class([
                        'flex h-9 min-w-9 items-center justify-center rounded-md border px-3 text-sm font-semibold',
                        'border-transparent text-white' => $step === $i,
                        'border-line bg-paper text-ink-soft' => $step !== $i,
                    ]) @if ($step === $i) style="background: var(--ce-accent);" @endif>
                        Step {{ $i }}
                    </li>
                @endfor
            </ol>
        @endif

        <form wire:submit="submit" class="space-y-5">
            <div class="sr-only" aria-hidden="true">
                <label for="website_url">Website</label>
                <input id="website_url" type="text" tabindex="-1" autocomplete="off" wire:model="website_url">
            </div>

            @if ($step === 1)
                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink">Upload Your Files *</label>
                    <div
                        data-quote-dropzone
                        class="flex min-h-36 cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed border-line bg-paper px-4 py-6 text-center"
                    >
                        <p class="text-sm font-medium text-ink">Drop files here or click to browse</p>
                        <p class="mt-1 text-xs text-ink-soft">
                            Up to {{ $maxFiles }} files, {{ $maxFileMb }}MB each.
                            Allowed: {{ strtoupper(implode(', ', $allowedExtensions)) }}
                        </p>
                        <input data-quote-file-input type="file" class="sr-only" multiple>
                    </div>
                    <ul data-quote-file-list class="mt-3 space-y-2 text-sm text-ink-soft"></ul>
                    @error('uploadUuids') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="mt-3 text-sm text-ink-soft">{{ $uploadNote }}</p>
                </div>
            @endif

            @if ($division->isImage() && $step === 1)
                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="quote-name">Full Name *</label>
                    <input id="quote-name" type="text" wire:model="name" class="ce-input">
                    @error('name') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-ink" for="quote-phone">Phone</label>
                        <input id="quote-phone" type="text" wire:model="phone" class="ce-input">
                        @error('phone') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-ink" for="quote-website">Website</label>
                        <input id="quote-website" type="url" wire:model="website" class="ce-input">
                        @error('website') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-ink" for="quote-return-type">Return file type</label>
                        <input id="quote-return-type" type="text" wire:model="return_file_type" class="ce-input">
                        @error('return_file_type') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-ink" for="quote-service">Services</label>
                        <select id="quote-service" wire:model="service" class="ce-input">
                            <option value="">Select a service</option>
                            @foreach ($serviceOptions as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('service') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="quote-email">Email *</label>
                    <input id="quote-email" type="email" wire:model="email" class="ce-input">
                    @error('email') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="quote-instructions">Your Instructions *</label>
                    <textarea id="quote-instructions" rows="5" wire:model="instructions" class="ce-input"></textarea>
                    @error('instructions') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            @if ($division->isVideo() && $step === 2)
                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="quote-name">Full Name *</label>
                    <input id="quote-name" type="text" wire:model="name" class="ce-input">
                    @error('name') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="quote-email">Email *</label>
                    <input id="quote-email" type="email" wire:model="email" class="ce-input">
                    @error('email') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-ink" for="quote-phone">Phone</label>
                        <input id="quote-phone" type="text" wire:model="phone" class="ce-input">
                        @error('phone') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-ink" for="quote-website">Website</label>
                        <input id="quote-website" type="url" wire:model="website" class="ce-input">
                        @error('website') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <fieldset>
                    <legend class="mb-3 text-sm font-semibold text-ink">I'm Looking For *</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($lookingForOptions as $option)
                            <label class="flex items-start gap-2 text-sm text-ink">
                                <input type="checkbox" value="{{ $option }}" wire:model="looking_for" class="mt-1">
                                <span>{{ $option }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('looking_for') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('looking_for.*') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </fieldset>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-ink" for="quote-instructions">Your Instructions *</label>
                    <textarea id="quote-instructions" rows="5" wire:model="instructions" class="ce-input"></textarea>
                    @error('instructions') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @if ($totalSteps > 1)
                    <button
                        type="button"
                        class="ce-btn-outline"
                        wire:click="previousStep"
                        @disabled($step === 1)
                    >
                        Previous
                    </button>

                    @if ($step < $totalSteps)
                        <button type="button" class="ce-btn-primary" wire:click="nextStep">
                            Next
                        </button>
                    @else
                        <button type="submit" class="ce-btn-primary" wire:loading.attr="disabled">
                            Submit
                        </button>
                    @endif
                @else
                    <button type="submit" class="ce-btn-primary" wire:loading.attr="disabled">
                        Submit
                    </button>
                @endif
            </div>
        </form>

        <p class="mt-6 text-sm text-ink-soft">
            By submitting Quote you are automatically agreeing with our
            <a href="{{ $termsUrl }}" class="font-medium underline" style="color: var(--ce-accent);">Terms and Conditions</a>
            and
            <a href="{{ $privacyUrl }}" class="font-medium underline" style="color: var(--ce-accent);">Privacy Policy</a>.
        </p>
        <p class="mt-2 text-sm text-ink-soft">We usually reply within {{ $replyMinutes }} minutes.</p>
    @endif
</div>
