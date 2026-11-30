@php
    use Illuminate\Support\Facades\Storage;

    $items = $data['items'] ?? null;
    if (! is_array($items) || $items === []) {
        $items = collect($data['stats'] ?? [])->map(fn (array $stat): array => [
            'big_text' => $stat['big_text'] ?? $stat['number'] ?? '',
            'small_text' => $stat['small_text'] ?? $stat['label'] ?? '',
            'icon_image' => $stat['icon_image'] ?? null,
        ])->all();
    }

    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $introText = $data['intro_text'] ?? '';
    $ctaLabel = $data['cta_label'] ?? null;
    $ctaUrl = $data['cta_url'] ?? null;
    $onAccent = in_array($data['background'] ?? 'white', ['brand_dark', 'accent'], true);
@endphp

<x-block-section :data="$data" data-type="stats" class="block-stats">
    <x-section-header
        :eyebrow="$eyebrow"
        :title="$sectionTitle"
        :intro="$introText"
        :on-accent="$onAccent"
    />

    <div @class([
        'grid gap-10 sm:grid-cols-2 lg:grid-cols-4',
        'mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($introText),
    ])>
        @foreach ($items as $item)
            <div>
                @if (! empty($item['icon_image']))
                    <img src="{{ Storage::disk('public')->url($item['icon_image']) }}" alt="{{ $item['small_text'] ?? $item['label'] ?? 'Stat icon' }}" class="mb-3 h-10 w-10 object-contain" loading="lazy">
                @endif
                <p @class([
                    'text-4xl font-bold tracking-tight md:text-5xl',
                    'text-white' => $onAccent,
                ]) style="{{ $onAccent ? '' : 'color: var(--ce-accent);' }}">
                    {{ $item['big_text'] ?? $item['number'] ?? '' }}
                </p>
                <p @class(['mt-2 text-sm', 'text-white/75' => $onAccent, 'text-ink-soft' => ! $onAccent])>
                    {{ $item['small_text'] ?? $item['label'] ?? '' }}
                </p>
            </div>
        @endforeach
    </div>

    @if (filled($ctaLabel) && filled($ctaUrl))
        <div class="mt-10">
            <a href="{{ $ctaUrl }}" class="{{ $onAccent ? 'ce-btn-on-accent' : 'ce-btn-primary' }}">{{ $ctaLabel }}</a>
        </div>
    @endif
</x-block-section>
