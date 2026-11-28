@php
    use App\Models\Page;
    use Illuminate\Support\Facades\Storage;

    $cards = $data['cards'] ?? null;
    $legacyIds = $data['page_ids'] ?? [];

    if (! is_array($cards) || $cards === []) {
        // Legacy Phase C shape: page_ids[]
        $cards = collect($legacyIds)->map(fn ($id): array => [
            'mode' => 'page',
            'page_id' => $id,
        ])->all();
    }

    $pageIds = collect($cards)
        ->filter(fn (array $card): bool => ($card['mode'] ?? 'manual') === 'page' && filled($card['page_id'] ?? null))
        ->pluck('page_id')
        ->all();

    $pages = blank($pageIds) ? collect() : Page::query()->whereIn('id', $pageIds)->get()->keyBy('id');
    $sectionTitle = $data['section_title'] ?? '';
    $moreLabel = $data['more_label'] ?? null;
    $moreUrl = $data['more_url'] ?? null;
@endphp

<section class="block block-services-grid ce-container py-16 md:py-24" data-type="services_grid">
    @if (filled($sectionTitle))
        <h2 class="mb-10 font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $sectionTitle }}</h2>
    @endif

    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($cards as $card)
            @php
                $mode = $card['mode'] ?? 'manual';
                $title = $card['title'] ?? '';
                $link = $card['link'] ?? '#';
                $icon = $card['icon_image'] ?? null;

                $service = null;
                $featured = null;

                if ($mode === 'page') {
                    $service = $pages->get($card['page_id'] ?? null);
                    if ($service) {
                        $title = filled($title) ? $title : $service->title;
                        $link = url('/'.$service->slug);
                        $featured = $service->getFirstMediaUrl('featured_image');
                    }
                }
            @endphp

            @continue($mode === 'page' && ! $service)

            <a href="{{ $link }}" class="group block overflow-hidden rounded-2xl border border-line bg-white transition hover:border-[color:var(--ce-accent)]">
                @if ($icon)
                    <div class="flex aspect-[16/10] items-center justify-center bg-paper-deep p-8">
                        <img src="{{ Storage::disk('public')->url($icon) }}" alt="" class="h-16 w-16 object-contain">
                    </div>
                @elseif (! empty($featured))
                    <img src="{{ $featured }}" alt="" class="aspect-[16/10] w-full object-cover transition duration-500 group-hover:scale-[1.03]">
                @else
                    <div class="aspect-[16/10] w-full bg-paper-deep"></div>
                @endif
                <div class="p-5">
                    <h3 class="font-display text-xl font-bold tracking-tight">{{ $title }}</h3>
                </div>
            </a>
        @endforeach
    </div>

    @if (filled($moreLabel) && filled($moreUrl))
        <div class="mt-10 text-center">
            <a href="{{ $moreUrl }}" class="text-sm font-semibold underline-offset-4 hover:underline" style="color: var(--ce-accent);">
                {{ $moreLabel }}
            </a>
        </div>
    @endif
</section>
