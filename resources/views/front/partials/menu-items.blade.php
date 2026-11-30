@php
    $variant = $variant ?? 'desktop';
    $depth = $depth ?? 1;
@endphp

@if (! empty($nodes))
    <ul
        @class([
            'contents' => $variant === 'header' && $depth === 1,
            'absolute left-0 top-full z-40 mt-1 hidden min-w-52 rounded-lg border border-line bg-white p-2 text-ink shadow-lg group-hover:block group-focus-within:block' => $variant === 'header' && $depth === 2,
            'ms-3 mt-1 space-y-1 border-s border-line ps-3' => $variant === 'header' && $depth > 2,
            'flex flex-wrap items-center gap-x-1 gap-y-1' => $variant === 'desktop' && $depth === 1,
            'absolute left-0 top-full z-40 mt-1 hidden min-w-52 rounded-lg border border-line bg-white p-2 text-ink shadow-lg group-hover:block group-focus-within:block' => $variant === 'desktop' && $depth === 2,
            'ms-3 mt-1 space-y-1 border-s border-line ps-3' => $variant === 'desktop' && $depth > 2,
            'space-y-1' => $variant === 'mobile' && $depth === 1,
            'ms-3 mt-1 space-y-1 border-s border-line ps-3' => $variant === 'mobile' && $depth > 1,
        ])
    >
        @foreach ($nodes as $node)
            @php
                $hasChildren = ! empty($node['children']);
                $isLabel = ($node['type'] ?? null) === 'label' || blank($node['url'] ?? null);
            @endphp
            <li @class([
                'group relative' => ($variant === 'desktop' || $variant === 'header') && $depth === 1 && $hasChildren,
            ])>
                @if (! $isLabel)
                    <a
                        href="{{ $node['url'] }}"
                        target="{{ $node['target'] ?? '_self' }}"
                        @class([
                            'border-b-2 border-transparent py-1.5 text-ink-soft transition-[color] duration-[180ms] hover:text-ink' => $variant === 'header' && $depth === 1,
                            'block rounded-md px-3 py-2 text-sm text-ink hover:bg-paper' => $variant === 'header' && $depth > 1,
                            'inline-flex items-center gap-1 rounded-md px-3 py-2 text-sm font-medium opacity-85 transition hover:opacity-100' => $variant === 'desktop' && $depth === 1,
                            'block rounded-md px-3 py-2 text-sm text-ink hover:bg-paper-deep' => $variant === 'desktop' && $depth > 1,
                            'block rounded-md px-2 py-2 text-sm text-ink hover:bg-paper-deep' => $variant === 'mobile',
                        ])
                    >
                        <span>{{ $node['title'] }}</span>
                        @if (! empty($node['badge']))
                            <span class="rounded bg-black/10 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide">{{ $node['badge'] }}</span>
                        @endif
                    </a>
                @else
                    <span
                        @class([
                            'border-b-2 border-transparent py-1.5 font-semibold text-ink' => $variant === 'header' && $depth === 1,
                            'block px-3 py-2 text-xs font-semibold uppercase tracking-wide text-ink-soft' => $variant === 'header' && $depth > 1,
                            'inline-flex items-center rounded-md px-3 py-2 text-sm font-semibold' => $variant === 'desktop' && $depth === 1,
                            'block px-3 py-2 text-xs font-semibold uppercase tracking-wide text-ink-soft' => $variant === 'desktop' && $depth > 1,
                            'block px-2 py-2 text-xs font-semibold uppercase tracking-wide text-ink-soft' => $variant === 'mobile',
                        ])
                    >
                        {{ $node['title'] }}
                    </span>
                @endif

                @include('front.partials.menu-items', [
                    'nodes' => $node['children'] ?? [],
                    'variant' => $variant,
                    'depth' => $depth + 1,
                ])
            </li>
        @endforeach
    </ul>
@endif
