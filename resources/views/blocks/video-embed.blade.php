@php
    use Illuminate\Support\Facades\Storage;
    $url = $data['url'] ?? '';
    $poster = $data['poster'] ?? null;
    $embed = null;

    if (str_contains($url, 'youtube.com') || str_contains($url, 'youtu.be')) {
        preg_match('/(?:v=|youtu\.be\/)([^&]+)/', $url, $m);
        $id = $m[1] ?? null;
        $embed = $id ? 'https://www.youtube.com/embed/'.$id : null;
    } elseif (str_contains($url, 'vimeo.com')) {
        preg_match('/vimeo\.com\/(\d+)/', $url, $m);
        $id = $m[1] ?? null;
        $embed = $id ? 'https://player.vimeo.com/video/'.$id : null;
    }
@endphp

<section class="block block-video-embed ce-container py-16 md:py-24" data-type="video_embed">
    <div class="overflow-hidden rounded-2xl bg-ink">
        @if ($embed)
            <div class="aspect-video">
                <iframe src="{{ $embed }}" class="h-full w-full" allowfullscreen loading="lazy" title="Video"></iframe>
            </div>
        @elseif (filled($url))
            <video
                class="aspect-video w-full object-cover"
                src="{{ str_starts_with($url, 'http') ? $url : Storage::disk('public')->url($url) }}"
                @if (filled($poster)) poster="{{ Storage::disk('public')->url($poster) }}" @endif
                controls
            ></video>
        @endif
    </div>
</section>
