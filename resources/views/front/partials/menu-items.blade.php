@php
    $variant = $variant ?? 'desktop';
    $depth = $depth ?? 1;
    $isHome = $isHome ?? false;
    $currentPath = $currentPath ?? trim(request()->path(), '/');
@endphp

@if (! empty($nodes))
    <ul
        @class([
            'contents' => $variant === 'header' && $depth === 1,
            'ce-mega absolute inset-x-0 top-full z-40 hidden border-b border-line bg-white shadow-[0_18px_40px_rgba(15,23,42,0.12)] group-hover:block group-focus-within:block' => $variant === 'header' && $depth === 2 && ($isMegaParent ?? false),
            'absolute left-0 top-full z-40 mt-1 hidden min-w-56 rounded-xl border border-line bg-white p-2 text-ink shadow-xl group-hover:block group-focus-within:block' => $variant === 'header' && $depth === 2 && ! ($isMegaParent ?? false),
            'space-y-1.5' => $variant === 'header' && $depth > 2,
            'flex flex-wrap items-center gap-x-1 gap-y-1' => $variant === 'desktop' && $depth === 1,
            'absolute left-0 top-full z-40 mt-1 hidden min-w-56 rounded-xl border border-line bg-white p-2 text-ink shadow-xl group-hover:block group-focus-within:block' => $variant === 'desktop' && $depth === 2,
            'ms-3 mt-1 space-y-1 border-s border-line ps-3' => ($variant === 'desktop' && $depth > 2) || ($variant === 'header' && $depth > 2 && ! ($isMegaParent ?? false)),
            'space-y-1' => $variant === 'mobile' && $depth === 1,
            'ms-3 mt-1 space-y-1 border-s border-line ps-3' => $variant === 'mobile' && $depth > 1,
        ])
    >
        @if ($variant === 'header' && $depth === 2 && ($isMegaParent ?? false))
            <li class="ce-container grid list-none gap-8 py-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($nodes as $column)
                    @php
                        $columnHasChildren = ! empty($column['children']);
                        $columnIsLabel = ($column['type'] ?? null) === 'label' || blank($column['url'] ?? null);
                    @endphp
                    <div class="min-w-0">
                        @if (! $columnIsLabel)
                            <a href="{{ $column['url'] }}" target="{{ $column['target'] ?? '_self' }}" class="ce-mega-title">
                                {{ $column['title'] }}
                            </a>
                        @else
                            <span class="ce-mega-title">{{ $column['title'] }}</span>
                        @endif

                        @if ($columnHasChildren)
                            <ul class="mt-3 space-y-1.5">
                                @foreach ($column['children'] as $child)
                                    @php $childIsLabel = ($child['type'] ?? null) === 'label' || blank($child['url'] ?? null); @endphp
                                    <li>
                                        @if (! $childIsLabel)
                                            <a
                                                href="{{ $child['url'] }}"
                                                target="{{ $child['target'] ?? '_self' }}"
                                                class="ce-mega-link"
                                            >
                                                {{ $child['title'] }}
                                            </a>
                                        @else
                                            <span class="block text-sm text-ink-soft">{{ $child['title'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </li>
        @else
            @foreach ($nodes as $node)
                @php
                    $hasChildren = ! empty($node['children']);
                    $isLabel = ($node['type'] ?? null) === 'label' || blank($node['url'] ?? null);
                    $isMega = $variant === 'header' && $depth === 1 && $hasChildren && ($node['is_mega'] ?? false);
                    $nodePath = filled($node['url'] ?? null) ? trim(parse_url((string) $node['url'], PHP_URL_PATH) ?: '', '/') : null;
                    $isActiveLink = $variant === 'header'
                        && $depth === 1
                        && ! $isLabel
                        && (
                            ($isHome && strcasecmp((string) ($node['title'] ?? ''), 'Home') === 0)
                            || ($nodePath !== null && $nodePath !== '' && $nodePath === $currentPath)
                        );
                @endphp
                <li @class([
                    'group relative' => ($variant === 'desktop' || $variant === 'header') && $depth === 1 && $hasChildren && ! $isMega,
                    'group static' => $isMega,
                ])>
                    @if (! $isLabel)
                        <a
                            href="{{ $node['url'] }}"
                            target="{{ $node['target'] ?? '_self' }}"
                            @if ($isActiveLink) aria-current="page" @endif
                            @class([
                                'inline-flex items-center gap-1 border-b-2 px-2.5 py-2 transition-[color,border-color] duration-[180ms]' => $variant === 'header' && $depth === 1,
                                'border-[color:var(--ce-accent)] text-[color:var(--ce-accent)]' => $variant === 'header' && $depth === 1 && $isActiveLink,
                                'border-transparent text-ink-soft hover:text-ink' => $variant === 'header' && $depth === 1 && ! $isActiveLink,
                                'block rounded-md px-3 py-2 text-sm normal-case tracking-normal text-ink hover:bg-paper' => $variant === 'header' && $depth > 1,
                                'inline-flex items-center gap-1 rounded-md px-3 py-2 text-sm font-medium opacity-85 transition hover:opacity-100' => $variant === 'desktop' && $depth === 1,
                                'block rounded-md px-3 py-2 text-sm text-ink hover:bg-paper-deep' => $variant === 'desktop' && $depth > 1,
                                'block rounded-md px-2 py-2 text-sm text-ink hover:bg-paper-deep' => $variant === 'mobile',
                            ])
                        >
                            <span>{{ $node['title'] }}</span>
                            @if ($hasChildren && $variant === 'header' && $depth === 1)
                                <svg class="h-3 w-3 opacity-70" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                                    <path d="M2.2 4.2a.75.75 0 0 1 1.06 0L6 6.94l2.74-2.74a.75.75 0 1 1 1.06 1.06l-3.27 3.27a.75.75 0 0 1-1.06 0L2.2 5.26a.75.75 0 0 1 0-1.06Z" />
                                </svg>
                            @endif
                            @if (! empty($node['badge']))
                                <span class="rounded bg-black/10 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide">{{ $node['badge'] }}</span>
                            @endif
                        </a>
                    @else
                        <span
                            @class([
                                'inline-flex items-center gap-1 border-b-2 border-transparent px-2.5 py-2 font-semibold text-ink-soft transition-[color] duration-[180ms] group-hover:text-ink' => $variant === 'header' && $depth === 1,
                                'block px-3 py-2 text-xs font-semibold uppercase tracking-wide text-ink-soft' => $variant === 'header' && $depth > 1,
                                'inline-flex items-center rounded-md px-3 py-2 text-sm font-semibold' => $variant === 'desktop' && $depth === 1,
                                'block px-3 py-2 text-xs font-semibold uppercase tracking-wide text-ink-soft' => $variant === 'desktop' && $depth > 1,
                                'block px-2 py-2 text-xs font-semibold uppercase tracking-wide text-ink-soft' => $variant === 'mobile',
                            ])
                        >
                            <span>{{ $node['title'] }}</span>
                            @if ($hasChildren && $variant === 'header' && $depth === 1)
                                <svg class="h-3 w-3 opacity-70" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                                    <path d="M2.2 4.2a.75.75 0 0 1 1.06 0L6 6.94l2.74-2.74a.75.75 0 1 1 1.06 1.06l-3.27 3.27a.75.75 0 0 1-1.06 0L2.2 5.26a.75.75 0 0 1 0-1.06Z" />
                                </svg>
                            @endif
                        </span>
                    @endif

                    @include('front.partials.menu-items', [
                        'nodes' => $node['children'] ?? [],
                        'variant' => $variant,
                        'depth' => $depth + 1,
                        'isMegaParent' => $isMega,
                        'isHome' => $isHome,
                        'currentPath' => $currentPath,
                    ])
                </li>
            @endforeach
        @endif
    </ul>
@endif
