@extends('front.layout')

@section('content')
    <article>
        <header class="ce-container pb-10 pt-12 md:pt-16">
            <p class="ce-eyebrow">{{ $division->name }}</p>
            <h1 class="mt-3 max-w-3xl text-4xl font-bold tracking-tight text-ink md:text-5xl">{{ $post->title }}</h1>
            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm font-semibold uppercase tracking-wide text-ink-soft">
                @if ($post->published_at)
                    <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('M j, Y') }}</time>
                @endif
                @if ($post->category)
                    <span>{{ $post->category->name }}</span>
                @endif
            </div>
        </header>

        @php($image = $post->getFirstMediaUrl('featured_image'))
        @if ($image)
            <div class="ce-container">
                <img src="{{ $image }}" alt="{{ $post->title }}" class="w-full rounded-lg border border-line object-cover" loading="eager">
            </div>
        @endif

        <section class="ce-section">
            <div class="ce-container">
                <div class="prose prose-slate mx-auto max-w-3xl text-[17px] leading-relaxed text-ink">
                    {!! $post->content !!}
                </div>
            </div>
        </section>

        @if ($related->isNotEmpty())
            <section class="ce-section ce-section-alt">
                <div class="ce-container">
                    <x-section-header eyebrow="More" title="Related posts" />
                    <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($related as $relatedPost)
                            <article class="ce-card overflow-hidden">
                                <a href="{{ $division->blogUrl($relatedPost->slug) }}" class="block">
                                    @php($relatedImage = $relatedPost->getFirstMediaUrl('featured_image'))
                                    @if ($relatedImage)
                                        <img src="{{ $relatedImage }}" alt="{{ $relatedPost->title }}" class="aspect-[16/10] w-full object-cover" loading="lazy">
                                    @else
                                        <div class="flex aspect-[16/10] w-full items-center justify-center bg-paper text-xs text-ink-soft">[Post image]</div>
                                    @endif
                                    <div class="p-6">
                                        <h3 class="text-lg font-semibold text-ink">{{ $relatedPost->title }}</h3>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="relative overflow-hidden" style="background: var(--ce-accent);">
            <div class="ce-container relative flex flex-wrap items-center justify-between gap-6 py-16">
                <div class="min-w-0 flex-1 basis-[420px]">
                    <h2 class="text-[32px] font-bold leading-[1.2] tracking-[-0.015em] text-white">Ready to start a project?</h2>
                    <p class="mt-2.5 text-[17px] text-white/90">Tell us what you need and we will reply with next steps.</p>
                </div>
                <a href="{{ $division->primaryCtaUrl() }}" class="ce-btn-on-accent inline-flex px-6">
                    {{ $division->primaryCtaLabel() }}
                </a>
            </div>
        </section>
    </article>
@endsection
