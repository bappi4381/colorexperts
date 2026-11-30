@props([
    'division' => null,
    'title' => '',
    'excerpt' => null,
    'breadcrumbs' => [],
])

@php
    $crumbs = $breadcrumbs !== [] ? $breadcrumbs : array_values(array_filter([
        [
            'label' => $division?->name ?? 'Home',
            'url' => $division?->homeUrl() ?? '/',
        ],
        [
            'label' => $title,
            'url' => null,
        ],
    ]));
@endphp

<header {{ $attributes->class(['ce-page-header border-b border-line bg-white']) }}>
    <div class="ce-container flex min-h-[220px] flex-col justify-center py-12 md:min-h-[260px] md:py-16">
        @if (count($crumbs) > 0)
            <nav aria-label="Breadcrumb" class="mb-4">
                <ol class="flex flex-wrap items-center gap-2 text-sm text-ink-soft">
                    @foreach ($crumbs as $index => $crumb)
                        <li class="flex items-center gap-2">
                            @if ($index > 0)
                                <span aria-hidden="true" class="text-line">/</span>
                            @endif
                            @if (! empty($crumb['url']) && $index < count($crumbs) - 1)
                                <a href="{{ $crumb['url'] }}" class="hover:text-ink">{{ $crumb['label'] }}</a>
                            @else
                                <span @class(['text-ink' => $index === count($crumbs) - 1])>{{ $crumb['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        @if ($division)
            <p class="ce-eyebrow">{{ $division->name }}</p>
        @endif

        <h1 class="mt-3 text-4xl font-bold tracking-tight text-ink md:text-5xl">
            {{ $title }}
        </h1>

        @if (filled($excerpt))
            <p class="mt-4 max-w-2xl text-lg text-ink-soft">{{ $excerpt }}</p>
        @endif
    </div>
</header>
