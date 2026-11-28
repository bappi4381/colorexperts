@php
    use Illuminate\Support\Facades\Storage;

    $items = $data['items'] ?? null;
    if (! is_array($items) || $items === []) {
        // Legacy Phase C shape: stats[].number / stats[].label
        $items = collect($data['stats'] ?? [])->map(fn (array $stat): array => [
            'big_text' => $stat['big_text'] ?? $stat['number'] ?? '',
            'small_text' => $stat['small_text'] ?? $stat['label'] ?? '',
            'icon_image' => $stat['icon_image'] ?? null,
        ])->all();
    }

    $sectionTitle = $data['section_title'] ?? '';
    $ctaLabel = $data['cta_label'] ?? null;
    $ctaUrl = $data['cta_url'] ?? null;
@endphp

<section class="block block-stats bg-ink py-16 text-white md:py-20" data-type="stats">
    <div class="ce-container">
        @if (filled($sectionTitle))
            <h2 class="mb-10 font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $sectionTitle }}</h2>
        @endif

        <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($items as $item)
                <div>
                    @if (! empty($item['icon_image']))
                        <img src="{{ Storage::disk('public')->url($item['icon_image']) }}" alt="" class="mb-3 h-10 w-10 object-contain">
                    @endif
                    <p class="font-display text-4xl font-extrabold tracking-tight md:text-5xl" style="color: var(--ce-accent);">
                        {{ $item['big_text'] ?? $item['number'] ?? '' }}
                    </p>
                    <p class="mt-2 text-sm text-white/70">{{ $item['small_text'] ?? $item['label'] ?? '' }}</p>
                </div>
            @endforeach
        </div>

        @if (filled($ctaLabel) && filled($ctaUrl))
            <div class="mt-10">
                <a href="{{ $ctaUrl }}" class="ce-btn-primary">{{ $ctaLabel }}</a>
            </div>
        @endif
    </div>
</section>
