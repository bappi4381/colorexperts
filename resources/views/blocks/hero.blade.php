@php
    use Illuminate\Support\Facades\Storage;

    $heading = $data['heading'] ?? '';
    $subheading = $data['subheading'] ?? '';
    $buttons = $data['buttons'] ?? [];
    $backgroundType = $data['background_type'] ?? 'image';
    $overlay = (bool) ($data['overlay'] ?? true);
    $opacity = max(0, min(100, (int) ($data['overlay_opacity'] ?? 40))) / 100;
    $image = $data['background_image'] ?? null;
    $video = $data['background_video'] ?? null;
    $poster = $data['poster_image'] ?? null;
    $isFirst = $isFirst ?? false;
@endphp

<section
    class="relative isolate min-h-[100svh] overflow-hidden bg-ink text-white {{ $isFirst ? '' : 'mt-10' }}"
    data-type="hero"
>
    <div class="absolute inset-0 -z-20 overflow-hidden">
        @if ($backgroundType === 'video' && filled($video))
            <video
                class="ce-hero-media-animate h-full w-full object-cover"
                src="{{ Storage::disk('public')->url($video) }}"
                @if (filled($poster)) poster="{{ Storage::disk('public')->url($poster) }}" @endif
                autoplay
                muted
                loop
                playsinline
            ></video>
        @elseif (filled($image))
            <img
                class="ce-hero-media-animate h-full w-full object-cover"
                src="{{ Storage::disk('public')->url($image) }}"
                alt=""
            >
        @else
            <div
                class="h-full w-full"
                style="background:
                    radial-gradient(1200px 600px at 15% 20%, color-mix(in srgb, var(--ce-accent) 45%, transparent), transparent 60%),
                    radial-gradient(900px 500px at 85% 30%, color-mix(in srgb, var(--ce-accent) 22%, transparent), transparent 55%),
                    linear-gradient(160deg, #0b0d11 0%, #1a1f29 48%, #12151a 100%);"
            ></div>
        @endif
    </div>

    @if ($overlay)
        <div class="absolute inset-0 -z-10 bg-ink" style="opacity: {{ $opacity }};"></div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink via-ink/35 to-ink/10"></div>
    @endif

    <div class="ce-container flex min-h-[100svh] flex-col justify-center pb-16 pt-28 md:pb-20 md:pt-32">
        <div class="max-w-4xl">
            <p class="ce-rise ce-eyebrow">Color Experts</p>

            @if (filled($heading))
                <h1 class="ce-rise ce-rise-delay-1 mt-4 font-display text-5xl font-extrabold leading-[0.95] tracking-tight md:text-7xl">
                    {{ $heading }}
                </h1>
            @endif

            @if (filled($subheading))
                <p class="ce-rise ce-rise-delay-2 mt-5 max-w-xl text-base text-white/80 md:text-lg">
                    {{ $subheading }}
                </p>
            @endif

            @if (count($buttons))
                <div class="ce-rise ce-rise-delay-3 mt-8 flex flex-wrap gap-3">
                    @foreach ($buttons as $index => $button)
                        <a
                            href="{{ $button['url'] ?? '#' }}"
                            class="{{ $index === 0 ? 'ce-btn-primary' : 'ce-btn-ghost' }}"
                        >
                            {{ $button['label'] ?? '' }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
