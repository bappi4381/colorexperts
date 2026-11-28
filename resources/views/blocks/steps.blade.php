@php
    $items = $data['items'] ?? $data['steps'] ?? [];
    $sectionTitle = $data['section_title'] ?? '';
    $introText = $data['intro_text'] ?? '';
@endphp

<section class="block block-steps ce-container py-16 md:py-24" data-type="steps">
    @if (filled($sectionTitle))
        <h2 class="mb-4 font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $sectionTitle }}</h2>
    @endif
    @if (filled($introText))
        <p class="mb-10 max-w-2xl text-ink-soft">{{ $introText }}</p>
    @endif

    <ol class="grid gap-8 md:grid-cols-3">
        @foreach ($items as $index => $step)
            <li>
                @if (! empty($step['icon_image']))
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($step['icon_image']) }}" alt="" class="mb-3 h-10 w-10 object-contain">
                @endif
                <p class="font-display text-sm font-bold" style="color: var(--ce-accent);">0{{ $index + 1 }}</p>
                <h3 class="mt-3 font-display text-2xl font-bold tracking-tight">{{ $step['title'] ?? '' }}</h3>
                @if (! empty($step['text']))
                    <p class="mt-3 text-sm leading-relaxed text-ink-soft">{{ $step['text'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</section>
