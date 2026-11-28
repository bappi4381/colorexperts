@php
    use Illuminate\Support\Facades\Storage;

    $heading = $data['heading'] ?? '';
    $subheading = $data['subheading'] ?? ($data['text'] ?? '');
    $buttonLabel = $data['button_label'] ?? '';
    $buttonUrl = $data['button_url'] ?? '';
    $backgroundImage = $data['background_image'] ?? null;
    $textColor = $data['text_color'] ?? 'light';
    $isLight = $textColor === 'light';
@endphp

<section class="block block-cta-banner ce-container py-16 md:py-24" data-type="cta_banner">
    <div
        class="relative overflow-hidden rounded-2xl px-8 py-12 md:px-12 md:py-16 {{ $isLight ? 'bg-ink text-white' : 'bg-paper-deep text-ink' }}"
        @if (filled($backgroundImage))
            style="background-image: url('{{ Storage::disk('public')->url($backgroundImage) }}'); background-size: cover; background-position: center;"
        @endif
    >
        @if (filled($backgroundImage))
            <div class="absolute inset-0 {{ $isLight ? 'bg-ink/70' : 'bg-white/70' }}"></div>
        @endif
        <div class="relative max-w-2xl">
            <h2 class="font-display text-3xl font-extrabold tracking-tight md:text-5xl">{{ $heading }}</h2>
            @if (filled($subheading))
                <p class="mt-4 text-base md:text-lg {{ $isLight ? 'text-white/75' : 'text-ink-soft' }}">{{ $subheading }}</p>
            @endif
            @if (filled($buttonLabel) && filled($buttonUrl))
                <a href="{{ $buttonUrl }}" class="ce-btn-primary mt-8">{{ $buttonLabel }}</a>
            @endif
        </div>
    </div>
</section>
