@extends('front.layout')

@section('content')
    <header class="ce-container pb-10 pt-12 md:pt-16">
        <p class="ce-eyebrow">{{ $division->name }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight text-ink md:text-5xl">Blog</h1>
        <p class="mt-4 max-w-2xl text-lg text-ink-soft">
            Tips, process notes, and updates from the team.
        </p>
    </header>

    <section class="ce-section ce-section-alt">
        <div class="ce-container">
            @if ($categories->isNotEmpty())
                <div class="mb-10 flex flex-wrap gap-2">
                    <a
                        href="{{ $division->blogUrl() }}"
                        @class([
                            'inline-flex h-10 items-center rounded-md border px-4 text-sm font-semibold',
                            'border-transparent text-white' => $activeCategory === '',
                            'border-line bg-white text-ink' => $activeCategory !== '',
                        ])
                        @if ($activeCategory === '') style="background: var(--ce-accent);" @endif
                    >
                        All
                    </a>
                    @foreach ($categories as $category)
                        <a
                            href="{{ $division->blogUrl().'?category='.$category->slug }}"
                            @class([
                                'inline-flex h-10 items-center rounded-md border px-4 text-sm font-semibold',
                                'border-transparent text-white' => $activeCategory === $category->slug,
                                'border-line bg-white text-ink' => $activeCategory !== $category->slug,
                            ])
                            @if ($activeCategory === $category->slug) style="background: var(--ce-accent);" @endif
                        >
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($posts->isEmpty())
                <p class="text-ink-soft">No posts published yet.</p>
            @else
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $post)
                        <article class="ce-card overflow-hidden">
                            <a href="{{ $division->blogUrl($post->slug) }}" class="block">
                                @php($image = $post->getFirstMediaUrl('featured_image'))
                                @if ($image)
                                    <img src="{{ $image }}" alt="{{ $post->title }}" class="aspect-[16/10] w-full object-cover" loading="lazy">
                                @else
                                    <div class="flex aspect-[16/10] w-full items-center justify-center bg-paper text-xs text-ink-soft">[Post image]</div>
                                @endif
                                <div class="p-6">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold uppercase tracking-wide text-ink-soft">
                                        @if ($post->published_at)
                                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('M j, Y') }}</time>
                                        @endif
                                        @if ($post->category)
                                            <span>{{ $post->category->name }}</span>
                                        @endif
                                    </div>
                                    <h2 class="mt-2 text-lg font-semibold text-ink">{{ $post->title }}</h2>
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $posts->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
