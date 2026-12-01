@php
    $variant = $variant ?? 'header';
    $depth = $depth ?? 1;
    $isHome = $isHome ?? false;
    $currentPath = $currentPath ?? trim(request()->path(), '/');
    $activePageId = $activePageId ?? null;

    $nodePath = static function (?string $url): ?string {
        if (blank($url)) {
            return null;
        }

        return trim(parse_url($url, PHP_URL_PATH) ?: '', '/');
    };

    $nodeIsActive = static function (array $node) use ($isHome, $currentPath, $activePageId, $nodePath): bool {
        $type = $node['type'] ?? '';

        if ($type === 'page') {
            if ($activePageId !== null && (int) ($node['page_id'] ?? 0) === (int) $activePageId) {
                return true;
            }

            if ($isHome && ($node['page_is_home'] ?? false)) {
                return true;
            }
        }

        if (in_array($type, ['page', 'link'], true) && filled($node['url'] ?? null)) {
            $path = $nodePath($node['url']);

            return $path !== null && $path !== '' && $path === $currentPath;
        }

        return false;
    };

    $subtreeHasActive = null;
    $subtreeHasActive = static function (array $node) use (&$subtreeHasActive, $nodeIsActive): bool {
        if ($nodeIsActive($node)) {
            return true;
        }

        foreach ($node['children'] ?? [] as $child) {
            if ($subtreeHasActive($child)) {
                return true;
            }
        }

        return false;
    };
@endphp

@if (! empty($nodes))
    @if ($variant === 'mobile')
        <ul class="space-y-1" role="list">
            @foreach ($nodes as $node)
                @php
                    $type = $node['type'] ?? '';
                    $children = $node['children'] ?? [];
                    $hasChildren = $children !== [];
                    $isStructural = in_array($type, ['label', 'mega', 'group'], true);
                    $url = $node['url'] ?? null;
                    $selfActive = $nodeIsActive($node);
                    $branchActive = $subtreeHasActive($node);
                    $subId = 'menu-mobile-'.($node['id'] ?? md5(json_encode($node)));
                @endphp
                <li>
                    @if ($hasChildren)
                        <details class="group/acc rounded-md border border-transparent open:border-line open:bg-paper motion-safe:transition-colors motion-reduce:transition-none" @if ($branchActive) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-md px-2 py-2 text-sm font-semibold text-ink marker:content-none {{ $branchActive ? 'text-[color:var(--ce-accent)]' : '' }}">
                                <span>{{ $node['title'] }}</span>
                                <svg class="h-3.5 w-3.5 shrink-0 motion-safe:transition-transform motion-reduce:transition-none group-open/acc:rotate-180" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                                    <path d="M2.2 4.2a.75.75 0 0 1 1.06 0L6 6.94l2.74-2.74a.75.75 0 1 1 1.06 1.06l-3.27 3.27a.75.75 0 0 1-1.06 0L2.2 5.26a.75.75 0 0 1 0-1.06Z" />
                                </svg>
                            </summary>
                            <div id="{{ $subId }}" class="ms-2 border-s border-line ps-2 pb-2">
                                @include('front.partials.menu-items', [
                                    'nodes' => $children,
                                    'variant' => 'mobile',
                                    'depth' => $depth + 1,
                                    'currentPath' => $currentPath,
                                    'isHome' => $isHome,
                                    'activePageId' => $activePageId,
                                ])
                            </div>
                        </details>
                    @elseif (! $isStructural && filled($url))
                        <a
                            href="{{ $url }}"
                            target="{{ $node['target'] ?? '_self' }}"
                            @if ($selfActive) aria-current="page" @endif
                            class="flex items-center justify-between gap-2 rounded-md px-2 py-2 text-sm text-ink hover:bg-paper-deep {{ $selfActive ? 'font-semibold text-[color:var(--ce-accent)]' : '' }}"
                        >
                            <span>{{ $node['title'] }}</span>
                            @if (($node['show_from_price_badge'] ?? false) && filled($node['from_price'] ?? null))
                                <span class="rounded bg-black/8 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-soft">From {{ $node['from_price'] }}</span>
                            @endif
                        </a>
                    @else
                        <span class="block px-2 py-2 text-xs font-semibold uppercase tracking-wide text-ink-soft">{{ $node['title'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @elseif ($variant === 'header' && $depth === 2 && ($isMegaPanel ?? false))
        <li id="{{ $panelId ?? 'mega-panel' }}" class="ce-mega-panel pointer-events-auto absolute inset-x-0 top-full z-40 border-b border-line bg-white shadow-[0_18px_40px_rgba(15,23,42,0.12)] motion-safe:transition-opacity motion-reduce:transition-none">
            <div class="ce-container grid gap-8 py-8 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($nodes as $column)
                    @php
                        $columnType = $column['type'] ?? '';
                        $columnChildren = $column['children'] ?? [];
                    @endphp
                    <div class="min-w-0">
                        @if ($columnType === 'group' || $columnType === 'label' || $columnType === 'mega')
                            <span class="ce-mega-title">{{ $column['title'] }}</span>
                        @elseif (filled($column['url'] ?? null))
                            <a href="{{ $column['url'] }}" target="{{ $column['target'] ?? '_self' }}" class="ce-mega-title">{{ $column['title'] }}</a>
                        @else
                            <span class="ce-mega-title">{{ $column['title'] }}</span>
                        @endif

                        @if ($columnChildren !== [])
                            <ul class="mt-3 space-y-1.5">
                                @foreach ($columnChildren as $child)
                                    @php
                                        $childActive = $nodeIsActive($child) || $subtreeHasActive($child);
                                        $childUrl = $child['url'] ?? null;
                                    @endphp
                                    <li>
                                        @if (filled($childUrl))
                                            <a
                                                href="{{ $childUrl }}"
                                                target="{{ $child['target'] ?? '_self' }}"
                                                @if ($childActive) aria-current="page" @endif
                                                class="ce-mega-link {{ $childActive ? 'font-semibold text-[color:var(--ce-accent)]' : '' }}"
                                            >
                                                <span>{{ $child['title'] }}</span>
                                                @if (($child['show_from_price_badge'] ?? false) && filled($child['from_price'] ?? null))
                                                    <span class="ms-1 text-[10px] font-semibold uppercase tracking-wide text-ink-soft">· From {{ $child['from_price'] }}</span>
                                                @endif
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
            </div>
        </li>
    @else
        <ul
            @class([
                'contents' => $variant === 'header' && $depth === 1,
                'ce-menu-flyout absolute left-0 top-full z-40 mt-1 min-w-56 rounded-xl border border-line bg-white p-2 text-ink shadow-xl motion-safe:transition-opacity motion-reduce:transition-none' => $variant === 'header' && $depth === 2,
            ])
            role="list"
        >
            @foreach ($nodes as $node)
                @php
                    $type = $node['type'] ?? '';
                    $children = $node['children'] ?? [];
                    $hasChildren = $children !== [];
                    $isMega = $variant === 'header' && $depth === 1 && $type === 'mega';
                    $isStructural = in_array($type, ['label', 'mega', 'group'], true);
                    $url = $node['url'] ?? null;
                    $selfActive = $nodeIsActive($node);
                    $branchActive = $subtreeHasActive($node);
                    $menuKey = 'menu-'.($node['id'] ?? md5(json_encode($node)));
                @endphp
                <li
                    @class([
                        'group/menu relative' => $hasChildren && $variant === 'header',
                        'static' => $isMega,
                    ])
                    @if ($hasChildren && $variant === 'header') data-menu-item @endif
                >
                    @if ($hasChildren && $variant === 'header')
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 border-b-2 px-2.5 py-2 text-[13px] font-semibold uppercase tracking-[0.03em] motion-safe:transition-[color,border-color] motion-reduce:transition-none {{ $branchActive ? 'border-[color:var(--ce-accent)] text-[color:var(--ce-accent)]' : 'border-transparent text-ink-soft hover:text-ink' }}"
                            aria-haspopup="true"
                            aria-expanded="false"
                            aria-controls="{{ $menuKey }}-panel"
                            data-menu-trigger
                        >
                            <span>{{ $node['title'] }}</span>
                            <svg class="h-3 w-3 opacity-70" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                                <path d="M2.2 4.2a.75.75 0 0 1 1.06 0L6 6.94l2.74-2.74a.75.75 0 1 1 1.06 1.06l-3.27 3.27a.75.75 0 0 1-1.06 0L2.2 5.26a.75.75 0 0 1 0-1.06Z" />
                            </svg>
                        </button>
                        @include('front.partials.menu-items', [
                            'nodes' => $children,
                            'variant' => $variant,
                            'depth' => $depth + 1,
                            'isMegaPanel' => $isMega,
                            'panelId' => $menuKey.'-panel',
                            'currentPath' => $currentPath,
                            'isHome' => $isHome,
                            'activePageId' => $activePageId,
                        ])
                    @elseif (! $isStructural && filled($url))
                        <a
                            href="{{ $url }}"
                            target="{{ $node['target'] ?? '_self' }}"
                            @if ($selfActive) aria-current="page" @endif
                            @class([
                                'inline-flex items-center gap-1 border-b-2 px-2.5 py-2 text-[13px] font-semibold uppercase tracking-[0.03em] motion-safe:transition-[color,border-color] motion-reduce:transition-none' => $variant === 'header' && $depth === 1,
                                'border-[color:var(--ce-accent)] text-[color:var(--ce-accent)]' => $variant === 'header' && $depth === 1 && $selfActive,
                                'border-transparent text-ink-soft hover:text-ink' => $variant === 'header' && $depth === 1 && ! $selfActive,
                                'block rounded-md px-3 py-2 text-sm text-ink hover:bg-paper' => $variant === 'header' && $depth > 1,
                            ])
                        >
                            <span>{{ $node['title'] }}</span>
                            @if (($node['show_from_price_badge'] ?? false) && filled($node['from_price'] ?? null))
                                <span class="rounded bg-black/8 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-soft">From {{ $node['from_price'] }}</span>
                            @endif
                        </a>
                    @else
                        <span class="inline-flex items-center gap-1 border-b-2 border-transparent px-2.5 py-2 text-[13px] font-semibold uppercase tracking-[0.03em] text-ink-soft">{{ $node['title'] }}</span>
                    @endif

                    @if ($hasChildren && $variant !== 'header')
                        @include('front.partials.menu-items', [
                            'nodes' => $children,
                            'variant' => $variant,
                            'depth' => $depth + 1,
                            'currentPath' => $currentPath,
                            'isHome' => $isHome,
                            'activePageId' => $activePageId,
                        ])
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
@endif