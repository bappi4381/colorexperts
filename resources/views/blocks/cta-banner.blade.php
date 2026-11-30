@php
    use Illuminate\Support\Facades\Storage;

    $heading = $data['heading'] ?? '';
    $subheading = $data['subheading'] ?? ($data['text'] ?? '');
    $buttonLabel = $data['button_label'] ?? '';
    $buttonUrl = $data['button_url'] ?? '';
    $secondaryLabel = $data['secondary_button_label'] ?? '';
    $secondaryUrl = $data['secondary_button_url'] ?? '';
    $backgroundImage = $data['background_image'] ?? null;
@endphp

<x-block-section
    :data="$data"
    :force-accent="true"
    :contain="false"
    data-type="cta_banner"
    class="block-cta-banner relative overflow-hidden"
>
    @if (filled($backgroundImage))
        <div
            class="absolute inset-0 bg-cover bg-center"
            style="background-image: url('{{ Storage::disk('public')->url($backgroundImage) }}');"
            aria-hidden="true"
        ></div>
        <div class="absolute inset-0 bg-[var(--ce-accent)]/80" aria-hidden="true"></div>
    @endif

    <div class="ce-container relative flex flex-wrap items-center justify-between gap-6 py-4">
        <div class="min-w-0 flex-1 basis-[420px]">
            @if (filled($heading))
                <h2 class="text-[32px] font-bold leading-[1.2] tracking-[-0.015em] text-white">{{ $heading }}</h2>
            @endif
            @if (filled($subheading))
                <p class="mt-2.5 text-[17px] text-white/90">{{ $subheading }}</p>
            @endif
        </div>

        <div class="flex flex-wrap gap-3">
            @if (filled($buttonLabel) && filled($buttonUrl))
                <a href="{{ $buttonUrl }}" class="ce-btn-on-accent">{{ $buttonLabel }}</a>
            @endif
            @if (filled($secondaryLabel) && filled($secondaryUrl))
                <a href="{{ $secondaryUrl }}" class="ce-btn-on-dark">{{ $secondaryLabel }}</a>
            @endif
        </div>
    </div>
</x-block-section>
