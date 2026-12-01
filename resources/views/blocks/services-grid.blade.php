@php
    use App\Models\Page;
    use App\Services\PricingService;
    use Illuminate\Support\Facades\Storage;

    $cards = $data['cards'] ?? null;
    $legacyIds = $data['page_ids'] ?? [];

    if (! is_array($cards) || $cards === []) {
        $cards = collect($legacyIds)->map(fn ($id): array => [
            'mode' => 'page',
            'page_id' => $id,
        ])->all();
    }

    $pageIds = collect($cards)
        ->filter(fn (array $card): bool => ($card['mode'] ?? 'manual') === 'page' && filled($card['page_id'] ?? null))
        ->pluck('page_id')
        ->all();

    $pages = blank($pageIds)
        ? collect()
        : Page::query()->whereIn('id', $pageIds)->get()->keyBy('id');

    $pricing = app(PricingService::class);
    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $introText = $data['intro_text'] ?? '';
    $moreLabel = $data['more_label'] ?? null;
    $moreUrl = $data['more_url'] ?? null;
@endphp

<x-block-section :data="$data" data-type="services_grid" class="block-services-grid">
    <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$introText" />

    <div @class(['mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($introText), 'grid gap-6 md:grid-cols-2 lg:grid-cols-3'])>
        @foreach ($cards as $card)
            @php
                $mode = $card['mode'] ?? 'manual';
                $title = $card['title'] ?? '';
                $description = $card['description'] ?? '';
                $priceFrom = null;
                $link = $card['link'] ?? '#';
                $icon = $card['icon_image'] ?? null;
                $service = null;

                if ($mode === 'page') {
                    $service = $pages->get($card['page_id'] ?? null);
                    if ($service) {
                        $title = filled($title) ? $title : $service->title;
                        $link = $service->publicUrl();
                        if (blank($description) && filled($service->excerpt)) {
                            $description = $service->excerpt;
                        }
                        $priceFrom = $pricing->formattedStartsFromForPage($service);
                    }
                } else {
                    $priceFrom = filled($card['price_from'] ?? null) ? (string) $card['price_from'] : null;
                }
            @endphp

            @continue($mode === 'page' && ! $service)

            <a href="{{ $link }}" class="ce-card flex flex-col gap-2.5 p-7 no-underline transition">
                <span class="ce-icon-tile" aria-hidden="true">
                    @if ($icon)
                        <img src="{{ Storage::disk('public')->url($icon) }}" alt="{{ $title ?: 'Service icon' }}" class="h-5 w-5 object-contain">
                    @else
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m12 19 7-7 3 3-7 7-3-3z"/>
                            <path d="m18 13-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/>
                            <path d="m2 2 7.586 7.586"/>
                            <circle cx="11" cy="11" r="2"/>
                        </svg>
                    @endif
                </span>
                <span class="text-lg font-semibold text-ink">{{ $title }}</span>
                @if (filled($description))
                    <span class="flex-1 text-[15px] text-ink-soft">{{ $description }}</span>
                @endif
                @if (filled($priceFrom))
                    <span class="text-sm font-semibold" style="color: var(--ce-accent);">{{ $priceFrom }}</span>
                @endif
            </a>
        @endforeach
    </div>

    @if (filled($moreLabel) && filled($moreUrl))
        <div class="mt-10 text-center">
            <a href="{{ $moreUrl }}" class="text-[15px] font-semibold underline-offset-4 hover:underline" style="color: var(--ce-accent);">
                {{ $moreLabel }}
            </a>
        </div>
    @endif
</x-block-section>
