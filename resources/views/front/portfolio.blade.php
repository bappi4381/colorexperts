@extends('front.layout')

@section('content')
    <header class="ce-container pb-10 pt-12 md:pt-16">
        <p class="ce-eyebrow">{{ $division->name }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight text-ink md:text-5xl">Portfolio</h1>
        <p class="mt-4 max-w-2xl text-lg text-ink-soft">
            Selected before/after work and video samples across our divisions.
        </p>
    </header>

    <section class="ce-section ce-section-alt">
        <div class="ce-container">
            <div class="mb-10 flex flex-wrap gap-2">
                <a
                    href="{{ $division->portfolioUrl() }}"
                    @class([
                        'inline-flex h-10 items-center rounded-md border px-4 text-sm font-semibold',
                        'border-transparent text-white' => blank($activeFilter),
                        'border-line bg-white text-ink' => filled($activeFilter),
                    ])
                    @if (blank($activeFilter)) style="background: var(--ce-accent);" @endif
                >
                    All
                </a>
                @foreach ($divisions as $filterDivision)
                    <a
                        href="{{ $division->portfolioUrl($filterDivision->slug) }}"
                        @class([
                            'inline-flex h-10 items-center rounded-md border px-4 text-sm font-semibold',
                            'border-transparent text-white' => $activeFilter === $filterDivision->slug,
                            'border-line bg-white text-ink' => $activeFilter !== $filterDivision->slug,
                        ])
                        @if ($activeFilter === $filterDivision->slug) style="background: var(--ce-accent);" @endif
                    >
                        {{ $filterDivision->name }}
                    </a>
                @endforeach
            </div>

            @if ($items->isEmpty())
                <p class="text-ink-soft">No portfolio items yet.</p>
            @else
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        <article class="ce-card overflow-hidden">
                            @if ($item->isVideo())
                                @php($poster = $item->getFirstMediaUrl('poster') ?: $item->getFirstMediaUrl('after_image'))
                                <button
                                    type="button"
                                    class="group relative block w-full text-left"
                                    data-portfolio-video
                                    data-video-url="{{ $item->video_url }}"
                                    data-video-title="{{ $item->title }}"
                                >
                                    @if ($poster)
                                        <img src="{{ $poster }}" alt="{{ $item->title }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
                                    @else
                                        <div class="flex aspect-[4/3] w-full items-center justify-center bg-paper text-xs text-ink-soft">[Video poster]</div>
                                    @endif
                                    <span class="absolute inset-0 flex items-center justify-center bg-ink/30 transition group-hover:bg-ink/40">
                                        <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-white text-ink shadow">
                                            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    </span>
                                </button>
                            @else
                                <x-before-after-pair
                                    :before="$item->getFirstMediaUrl('before_image') ?: null"
                                    :after="$item->getFirstMediaUrl('after_image') ?: null"
                                    :title="$item->title"
                                    variant="side_by_side"
                                />
                            @endif

                            <div class="px-5 py-4">
                                <strong class="block text-base font-semibold text-ink">{{ $item->title }}</strong>
                                <p class="mt-1 text-sm text-ink-soft">
                                    {{ $item->division?->name }}
                                    @if ($item->category)
                                        · {{ $item->category }}
                                    @endif
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <dialog id="portfolio-video-dialog" class="m-auto w-[min(960px,92vw)] rounded-lg border border-line bg-white p-0 shadow-xl backdrop:bg-ink/60">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h2 id="portfolio-video-title" class="text-base font-semibold text-ink">Video</h2>
            <button type="button" class="ce-btn-outline h-9 px-3 text-sm" data-portfolio-video-close>Close</button>
        </div>
        <div class="aspect-video bg-ink">
            <iframe
                id="portfolio-video-frame"
                class="h-full w-full"
                src=""
                title="Portfolio video"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
            ></iframe>
        </div>
    </dialog>

    <script>
        (() => {
            const dialog = document.getElementById('portfolio-video-dialog');
            const frame = document.getElementById('portfolio-video-frame');
            const title = document.getElementById('portfolio-video-title');
            if (!dialog || !frame) return;

            document.querySelectorAll('[data-portfolio-video]').forEach((button) => {
                button.addEventListener('click', () => {
                    frame.src = button.getAttribute('data-video-url') || '';
                    if (title) title.textContent = button.getAttribute('data-video-title') || 'Video';
                    dialog.showModal();
                });
            });

            const close = () => {
                dialog.close();
                frame.src = '';
            };

            document.querySelectorAll('[data-portfolio-video-close]').forEach((button) => {
                button.addEventListener('click', close);
            });

            dialog.addEventListener('close', () => { frame.src = ''; });
        })();
    </script>
@endsection
