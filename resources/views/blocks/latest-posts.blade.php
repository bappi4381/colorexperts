@php
    use App\Models\Post;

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

<section class="block block-latest-posts ce-container py-16 md:py-24" data-type="latest_posts">
    @if (filled($sectionTitle))
        <h2 class="font-display text-3xl font-extrabold tracking-tight md:text-4xl">{{ $sectionTitle }}</h2>
    @endif
    @if (filled($subtext))
        <p class="mt-4 max-w-2xl text-ink-soft">{{ $subtext }}</p>
    @endif

    <div class="mt-10 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($posts as $post)
            <article>
                @php($image = $post->getFirstMediaUrl('featured_image'))
                @if ($image)
                    <img src="{{ $image }}" alt="" class="mb-4 aspect-[16/10] w-full object-cover">
                @endif
                <h3 class="font-display text-xl font-bold tracking-tight">{{ $post->title }}</h3>
                @if ($post->excerpt)
                    <p class="mt-2 line-clamp-3 text-sm text-ink-soft">{{ $post->excerpt }}</p>
                @endif
            </article>
        @endforeach
    </div>
</section>
