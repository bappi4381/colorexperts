@props([
    'title' => null,
    'success' => false,
])

<div {{ $attributes->class(['ce-form-card mx-auto w-full max-w-2xl rounded-lg border border-line bg-white p-6 shadow-sm md:p-8']) }}>
    @if ($success)
        <div class="rounded-lg border border-line bg-paper px-5 py-6 text-center">
            {{ $successBanner ?? '' }}
            @unless (isset($successBanner))
                <h2 class="text-2xl font-bold tracking-tight text-ink">Thank you</h2>
                <p class="mt-3 text-ink-soft">Your submission was received.</p>
            @endunless
        </div>
    @else
        @if (filled($title))
            <h2 class="mb-6 text-2xl font-bold tracking-tight text-ink">{{ $title }}</h2>
        @endif

        {{ $slot }}
    @endif
</div>
