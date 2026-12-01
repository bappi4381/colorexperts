@php
    $variant = $variant ?? 'header';
    $depth = $depth ?? 1;
    $isHome = $isHome ?? false;
    $currentPath = $currentPath ?? trim(request()->path(), '/');
    $activePageId = $activePageId ?? null;
    $division = $division ?? null;
    $videoHomeUrl = $videoHomeUrl ?? null;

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

    $isGoldLink = static function (array $node): bool {
        return ($node['title'] ?? '') === 'Upload Files';
    };
@endphp

@if ($variant === 'mega-host')
    @foreach ($nodes as $node)
        @if (($node['type'] ?? '') === 'mega' && ($node['children'] ?? []) !== [])
            @php
                $colCount = count($node['children']);
                $menuKey = 'menu-'.($node['id'] ?? md5(json_encode($node)));
            @endphp
            <div id="{{ $menuKey }}-panel" class="ce-mega-panel pointer-events-none absolute inset-x-0 top-0 z-40 hidden border-b border-line bg-white text-ink shadow-[0_18px_40px_rgba(15,23,42,0.18)] data-[open=true]:pointer-events-auto data-[open=true]:block" data-mega-panel data-open="false">
                <div class="ce-container ce-mega-in grid gap-7 py-7" style="--mega-cols: {{ $colCount }};">
                    @include('front.partials.menu-items', [
                        'nodes' => $node['children'],
                        'variant' => 'mega-columns',
                        'depth' => 2,
                        'currentPath' => $currentPath,
                        'isHome' => $isHome,
                        'activePageId' => $activePageId,
                    ])
                </div>
            </div>
        @endif
    @endforeach
@elseif ($variant === 'mega-columns')
    @foreach ($nodes as $column)
        @php $columnChildren = $column['children'] ?? []; @endphp
        <div class="min-w-0">
            <h4 class="mb-3 text-[17px] font-bold leading-snug text-[#1565c0]">{{ $column['title'] }}</h4>
            @if ($columnChildren !== [])
                <ul class="m-0 list-none space-y-0 p-0">
                    @foreach ($columnChildren as $child)
                        @php
                            $childActive = $nodeIsActive($child) || $subtreeHasActive($child);
                            $childUrl = $child['url'] ?? null;
                        @endphp
                        <li>
                            @if (filled($childUrl))
                                <a href="{{ $childUrl }}" @if ($childActive) aria-current="page" @endif class="block py-2 ps-1 text-[15.5px] text-slate-600 hover:text-[#1565c0] {{ $childActive ? 'font-semibold text-[#1565c0]' : '' }}">
                                    {{ $child['title'] }}
                                </a>
                            @else
                                <span class="block py-2 text-sm text-slate-400">{{ $child['title'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endforeach
@elseif ($variant === 'drawer')
    <div class="space-y-0">
        @foreach ($nodes as $node)
            @php
                $type = $node['type'] ?? '';
                $children = $node['children'] ?? [];
                $hasChildren = $children !== [];
                $url = $node['url'] ?? null;
                $selfActive = $nodeIsActive($node);
                $branchActive = $subtreeHasActive($node);
                $subId = 'drawer-'.($node['id'] ?? md5(json_encode($node)));
                $isGold = $isGoldLink($node);
            @endphp
            @if ($hasChildren)
                <details class="group border-t border-white/15" @if ($branchActive) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 py-4 text-base font-bold uppercase marker:content-none">
                        <span class="{{ $isGold ? 'text-[#fbbf24]' : '' }}">{{ $node['title'] }}</span>
                        <svg class="h-3 w-3 motion-safe:transition-transform group-open:rotate-180" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                            <path d="M2.2 4.2a.75.75 0 0 1 1.06 0L6 6.94l2.74-2.74a.75.75 0 1 1 1.06 1.06l-3.27 3.27a.75.75 0 0 1-1.06 0L2.2 5.26a.75.75 0 0 1 0-1.06Z"/>
                        </svg>
                    </summary>
                    <div class="pb-3 ps-1">
                        @if ($node['title'] === 'Video Production' && filled($videoHomeUrl))
                            <a href="{{ $videoHomeUrl }}" class="mb-2 block text-sm text-[#7cc0ff] hover:underline">Open Video Production home</a>
                        @endif
                        @include('front.partials.menu-items', [
                            'nodes' => $children,
                            'variant' => 'drawer-sub',
                            'depth' => $depth + 1,
                            'currentPath' => $currentPath,
                            'isHome' => $isHome,
                            'activePageId' => $activePageId,
                        ])
                    </div>
                </details>
            @elseif (filled($url))
                <a href="{{ $url }}" @if ($selfActive) aria-current="page" @endif class="block border-t border-white/15 py-4 text-base font-bold uppercase {{ $isGold ? 'text-[#fbbf24]' : '' }}">
                    {{ $node['title'] }}
                </a>
            @endif
        @endforeach
    </div>
@elseif ($variant === 'drawer-sub')
    @foreach ($nodes as $node)
        @php
            $children = $node['children'] ?? [];
            $hasChildren = $children !== [];
            $url = $node['url'] ?? null;
        @endphp
        @if ($hasChildren)
            <h4 class="mt-3 text-[15px] font-semibold text-[#7cc0ff]">{{ $node['title'] }}</h4>
            @foreach ($children as $child)
                @if (filled($child['url'] ?? null))
                    <a href="{{ $child['url'] }}" class="block py-2 text-[15px] text-white/85 hover:text-white">{{ $child['title'] }}</a>
                @endif
            @endforeach
        @elseif (filled($url))
            <a href="{{ $url }}" class="block py-2 text-[15px] text-white/85 hover:text-white">{{ $node['title'] }}</a>
        @endif
    @endforeach
@elseif (! empty($nodes))
    <ul
        @class([
            'm-0 flex list-none flex-wrap justify-end gap-0 p-0 max-[1180px]:[&_.ce-mega-in]:grid-cols-3' => $variant === 'header' && $depth === 1,
            'absolute left-0 top-[calc(100%-4px)] z-50 hidden min-w-[300px] border border-line bg-white py-0 text-start text-ink shadow-xl data-[open=true]:block' => $variant === 'header' && $depth === 2 && ! ($isMegaPanel ?? false),
        ])
        @if ($variant === 'header' && $depth === 2 && ! ($isMegaPanel ?? false)) data-dropdown-panel data-open="false" @endif
        role="list"
    >
        @foreach ($nodes as $node)
            @php
                $type = $node['type'] ?? '';
                $children = $node['children'] ?? [];
                $hasChildren = $children !== [];
                $isMega = $variant === 'header' && $depth === 1 && $type === 'mega';
                $isDropdown = $variant === 'header' && $depth === 1 && $hasChildren && ! $isMega;
                $isStructural = in_array($type, ['label', 'mega', 'group'], true);
                $url = $node['url'] ?? null;
                $selfActive = $nodeIsActive($node);
                $branchActive = $subtreeHasActive($node);
                $menuKey = 'menu-'.($node['id'] ?? md5(json_encode($node)));
                $isGold = $isGoldLink($node);
            @endphp
            <li @class(['relative' => $hasChildren && $variant === 'header', 'static' => $isMega]) @if ($hasChildren && $variant === 'header') data-menu-item @endif>
                @if ($hasChildren && $variant === 'header' && $depth === 1)
                    <button
                        type="button"
                        class="ce-nav-top inline-flex items-center gap-1.5 border-b-[3px] px-2.5 py-[30px] text-[13.5px] font-bold uppercase text-white transition-colors {{ $branchActive ? 'border-[#fbbf24] text-[#fbbf24]' : 'border-transparent hover:text-[#fbbf24]' }}"
                        aria-haspopup="true"
                        aria-expanded="false"
                        aria-controls="{{ $menuKey }}-panel"
                        data-menu-trigger
                        @if (filled($url)) data-division-nav-url="{{ $url }}" @endif
                    >
                        <span>{{ $node['title'] }}</span>
                        <svg class="h-[11px] w-[11px] opacity-70" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                            <path d="M2.2 4.2a.75.75 0 0 1 1.06 0L6 6.94l2.74-2.74a.75.75 0 1 1 1.06 1.06l-3.27 3.27a.75.75 0 0 1-1.06 0L2.2 5.26a.75.75 0 0 1 0-1.06Z"/>
                        </svg>
                    </button>
                    @if ($isDropdown)
                        @include('front.partials.menu-items', [
                            'nodes' => $children,
                            'variant' => 'header',
                            'depth' => $depth + 1,
                            'panelId' => $menuKey.'-panel',
                            'currentPath' => $currentPath,
                            'isHome' => $isHome,
                            'activePageId' => $activePageId,
                        ])
                    @endif
                @elseif (! $isStructural && filled($url))
                    <a
                        href="{{ $url }}"
                        target="{{ $node['target'] ?? '_self' }}"
                        @if ($selfActive) aria-current="page" @endif
                        @class([
                            'ce-nav-top inline-flex items-center border-b-[3px] px-2.5 py-[30px] text-[13.5px] font-bold uppercase transition-colors' => $variant === 'header' && $depth === 1,
                            'border-[#fbbf24] text-[#fbbf24]' => $variant === 'header' && $depth === 1 && ($selfActive || $isGold),
                            'border-transparent text-white hover:text-[#fbbf24]' => $variant === 'header' && $depth === 1 && ! $selfActive && ! $isGold,
                            'text-[#fbbf24]' => $variant === 'header' && $depth === 1 && $isGold && ! $selfActive,
                            'block border-b border-line px-5 py-3.5 text-[15.5px] font-normal normal-case text-slate-600 last:border-b-0 hover:bg-slate-100 hover:text-[#1565c0]' => $variant === 'header' && $depth > 1,
                        ])
                    >
                        {{ $node['title'] }}
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
@endif