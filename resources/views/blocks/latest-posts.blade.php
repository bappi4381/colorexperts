@php
    use App\Models\Post;

    $eyebrow = $data['eyebrow'] ?? '';
    $sectionTitle = $data['section_title'] ?? '';
    $subtext = $data['subtext'] ?? '';
    $count = max(3, min(8, (int) ($data['count'] ?? 3)));
    $categoryId = $data['category_id'] ?? null;

    $query = Post::query()
        ->published()
        ->orderByDesc('published_at')
        ->limit($count);

    if (filled($categoryId)) {
        $query->where('category_id', $categoryId);
    }

    if (isset($division) && $division?->id) {
        $query->forDivisionOrShared($division->id);
    }

    $posts = $query->get();
@endphp

<x-block-section :data="$data" data-type="latest_posts" class="block-latest-posts">
    <x-section-header :eyebrow="$eyebrow" :title="$sectionTitle" :intro="$subtext" />

    <div @class([
        'grid gap-6 md:grid-cols-2 lg:grid-cols-3',
        'mt-10' => filled($eyebrow) || filled($sectionTitle) || filled($subtext),
    ])>
        @foreach ($posts as $post)
            <article class="ce-card overflow-hidden">
                @php($image = $post->getFirstMediaUrl('featured_image'))
                @if ($image)
                    <img src="{{ $image }}" alt="{{ $post->title }}" class="aspect-[16/10] w-full object-cover" loading="lazy">
                @else
                    <div class="flex aspect-[16/10] w-full items-center justify-center bg-paper text-xs text-ink-soft">[Post image]</div>
                @endif
                <div class="p-6">
                    @if ($post->published_at)
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-soft">
                            {{ $post->published_at->format('M j, Y') }}
                        </p>
                    @endif
                    <h3 class="mt-2 text-lg font-semibold text-ink">{{ $post->title }}</h3>
                    @if ($post->excerpt)
                        <p class="mt-2 line-clamp-3 text-[15px] text-ink-soft">{{ $post->excerpt }}</p>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</x-block-section>
