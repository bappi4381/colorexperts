@php
    use App\Models\Page;
    use Illuminate\Support\Facades\Storage;

    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $introText = $data['intro_text'] ?? '';
    $displayStyle = ($data['display_style'] ?? 'side_by_side') === 'slider' ? 'slider' : 'side_by_side';
    $items = $data['items'] ?? [];

    $pageIds = collect($items)
        ->filter(fn (array $item): bool => ($item['link_mode'] ?? 'url') === 'page' && filled($item['page_id'] ?? null))
        ->pluck('page_id')
        ->all();

    $pages = blank($pageIds) ? collect() : Page::query()->whereIn('id', $pageIds)->get()->keyBy('id');
@endphp

<x-block-section :data="$data" data-type="before_after_grid" class="block-before-after-grid">
    <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$introText" />

    <div @class([
        'grid gap-6 md:grid-cols-2 lg:grid-cols-3',
        'mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($introText),
    ])>
        @foreach ($items as $item)
            @php
                $title = $item['title'] ?? 'Sample';
                $caption = $item['caption'] ?? '';
                $before = filled($item['before_image'] ?? null)
                    ? Storage::disk('public')->url($item['before_image'])
                    : null;
                $after = filled($item['after_image'] ?? null)
                    ? Storage::disk('public')->url($item['after_image'])
                    : null;
                $linkMode = $item['link_mode'] ?? 'url';
                $link = null;

                if ($linkMode === 'page') {
                    $linked = $pages->get($item['page_id'] ?? null);
                    $link = $linked?->publicUrl();
                } elseif ($linkMode !== 'none' && filled($item['link'] ?? null)) {
                    $link = $item['link'];
                }
            @endphp

            <article class="ce-card overflow-hidden">
                <x-before-after-pair
                    :before="$before"
                    :after="$after"
                    :title="$title"
                    :variant="$displayStyle"
                />
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <div class="min-w-0">
                        <strong class="block text-base font-semibold text-ink">{{ $title }}</strong>
                        @if (filled($caption))
                            <p class="mt-1 text-sm text-ink-soft">{{ $caption }}</p>
                        @endif
                    </div>
                    @if (filled($link))
                        <a href="{{ $link }}" class="shrink-0 text-sm font-semibold whitespace-nowrap" style="color: var(--ce-accent);">
                            View service →
                        </a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</x-block-section>
