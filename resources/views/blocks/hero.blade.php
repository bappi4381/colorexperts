@php
    use Illuminate\Support\Facades\Storage;

    $heading = $data['heading'] ?? '';
    $subheading = $data['subheading'] ?? '';
    $buttons = $data['buttons'] ?? [];
    $stats = collect($data['stats'] ?? [])->filter(fn (array $stat): bool => filled($stat['value'] ?? null));
    $backgroundType = $data['background_type'] ?? 'image';
    $overlay = (bool) ($data['overlay'] ?? true);
    $opacity = max(0, min(100, (int) ($data['overlay_opacity'] ?? 40))) / 100;
    $image = $data['background_image'] ?? null;
    $video = $data['background_video'] ?? null;
    $poster = $data['poster_image'] ?? null;
    $eyebrow = $division?->name ?? 'Color Experts';
@endphp

<section
    class="ce-hero relative isolate min-h-[480px] overflow-hidden bg-ink text-white md:min-h-[560px]"
    data-type="hero"
>
    <div class="absolute inset-0 -z-20 overflow-hidden">
        @if ($backgroundType === 'video' && filled($video))
            <video
                class="ce-hero-media h-full w-full object-cover"
                src="{{ Storage::disk('public')->url($video) }}"
                @if (filled($poster)) poster="{{ Storage::disk('public')->url($poster) }}" @endif
                autoplay
                muted
                loop
                playsinline
            ></video>
        @elseif (filled($image))
            <img
                class="ce-hero-media h-full w-full object-cover"
                src="{{ Storage::disk('public')->url($image) }}"
                alt="{{ filled($heading) ? $heading.' background' : 'Hero background' }}"
            >
        @else
            <div class="ce-hero-media ce-hero-fallback flex h-full w-full items-end justify-end p-4" aria-hidden="true">
                <span class="rounded-md border border-dashed border-line/70 px-2.5 py-1 text-xs text-line">
                    [Hero background: image or video, set from admin]
                </span>
            </div>
        @endif
    </div>

    @if ($overlay)
        <div class="absolute inset-0 -z-10 bg-ink" style="opacity: {{ $opacity }};"></div>
    @endif

    <div class="ce-hero-gradient absolute inset-0 -z-10" aria-hidden="true"></div>

    <div class="ce-container flex min-h-[480px] items-center py-24 md:min-h-[560px]">
        <div class="ce-hero-copy max-w-[640px] min-w-0">
            <p class="text-[13px] font-semibold uppercase tracking-[0.14em] text-line">
                {{ $eyebrow }}
            </p>

            <h1 class="mt-3.5 text-[48px] font-bold leading-[1.1] tracking-[-0.02em] text-white">
                {{ filled($heading) ? $heading : ($page->title ?? 'Color Experts') }}
            </h1>

            @if (filled($subheading))
                <p class="mt-5 max-w-[540px] text-lg text-line">
                    {{ $subheading }}
                </p>
            @endif

            @if (count($buttons))
                <div class="mt-8 flex flex-wrap gap-3">
                    @foreach ($buttons as $index => $button)
                        <a
                            href="{{ $button['url'] ?? '#' }}"
                            class="{{ $index === 0 ? 'ce-btn-primary' : 'ce-btn-on-dark' }}"
                        >
                            {{ $button['label'] ?? '' }}
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($stats->isNotEmpty())
                <div class="mt-9 flex flex-wrap gap-x-8 gap-y-3 text-sm text-white/80">
                    @foreach ($stats as $stat)
                        <span>
                            <strong class="text-lg font-semibold text-white">{{ $stat['value'] }}</strong>
                            {{ $stat['label'] ?? '' }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
