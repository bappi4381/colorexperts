@php
    use App\Models\Testimonial;
    use Illuminate\Support\Facades\Storage;

    $legacyItems = $data['items'] ?? $data['testimonials'] ?? [];
    $source = $data['source'] ?? null;
    $maxCount = max(1, (int) ($data['max_count'] ?? 5));
    $displayStyle = $data['display_style'] ?? 'carousel';

    if (! in_array($displayStyle, ['carousel', 'grid', 'stacked'], true)) {
        $displayStyle = 'carousel';
    }

    if ($source === 'pick' || $source === 'all' || array_key_exists('testimonial_ids', $data)) {
        $query = Testimonial::query()->active()->orderBy('sort_order')->orderBy('name');

        if ($source === 'pick') {
            $ids = $data['testimonial_ids'] ?? [];
            $query->whereIn('id', $ids);
            $byId = $query->get()->keyBy('id');
            $items = collect($ids)->map(fn ($id) => $byId->get($id))->filter()->take($maxCount);
        } else {
            $items = $query->limit($maxCount)->get();
        }

        $items = $items->map(fn (Testimonial $t): array => [
            'name' => $t->name,
            'role' => $t->role,
            'country' => $t->country,
            'text' => $t->text,
            'rating' => $t->rating,
            'avatar_url' => $t->getFirstMediaUrl('avatar') ?: null,
        ]);
    } else {
        // Legacy Phase C inline quotes
        $items = collect($legacyItems)->map(fn (array $item): array => [
            'name' => $item['name'] ?? '',
            'role' => $item['role'] ?? '',
            'country' => $item['country'] ?? null,
            'text' => $item['text'] ?? '',
            'rating' => $item['rating'] ?? null,
            'avatar_url' => ! empty($item['avatar']) ? Storage::disk('public')->url($item['avatar']) : null,
        ]);
    }

    $sectionTitle = $data['section_title'] ?? '';
    $subtext = $data['subtext'] ?? '';
@endphp

<section
    class="block block-testimonials border-y border-line bg-white py-16 md:py-24"
    data-type="testimonials"
    data-display-style="{{ $displayStyle }}"
>
    <div class="ce-container">
        @if (filled($sectionTitle))
            <h2 class="mb-3 font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $sectionTitle }}</h2>
        @endif
        @if (filled($subtext))
            <p class="mb-10 max-w-2xl text-ink-soft">{{ $subtext }}</p>
        @elseif ($displayStyle !== 'stacked')
            <div class="mb-10"></div>
        @endif

        @if ($displayStyle === 'carousel')
            <div class="ce-testimonial-carousel" data-testimonial-carousel>
                <div class="ce-testimonial-track" data-testimonial-track tabindex="0">
                    @foreach ($items as $item)
                        <article class="ce-testimonial-slide">
                            @include('blocks.partials.testimonial-card', ['item' => $item, 'variant' => 'carousel'])
                        </article>
                    @endforeach
                </div>
                @if ($items->count() > 1)
                    <div class="mt-6 flex items-center justify-between gap-4">
                        <div class="flex gap-2">
                            <button type="button" class="ce-testimonial-nav" data-testimonial-prev aria-label="Previous testimonial">
                                ‹
                            </button>
                            <button type="button" class="ce-testimonial-nav" data-testimonial-next aria-label="Next testimonial">
                                ›
                            </button>
                        </div>
                        <div class="flex gap-2" data-testimonial-dots role="tablist" aria-label="Testimonial slides"></div>
                    </div>
                @endif
            </div>
        @elseif ($displayStyle === 'stacked')
            <div class="mx-auto flex max-w-3xl flex-col gap-10">
                @foreach ($items as $item)
                    @include('blocks.partials.testimonial-card', ['item' => $item, 'variant' => 'stacked'])
                @endforeach
            </div>
        @else
            <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    @include('blocks.partials.testimonial-card', ['item' => $item, 'variant' => 'grid'])
                @endforeach
            </div>
        @endif
    </div>
</section>
