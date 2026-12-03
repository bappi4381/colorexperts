@php
    $logoUrl = $division->getFirstMediaUrl('logo') ?: null;
    $companyName = $siteSettings->get('company_name', 'Color Experts', $division) ?: 'Color Experts';

    $currentPath = trim(request()->path(), '/');
    $homePath = trim((string) ($division->url_prefix ?? ''), '/');
    $isHome = $currentPath === $homePath;

    $ctaUrl = $division->primaryCtaUrl();
    $ctaLabel = strtoupper($division->primaryCtaLabel());
    $topbarNodes = $topbarMenu ?? [];

    $menuData = [
        'nodes' => $menu ?? [],
        'depth' => 1,
        'currentPath' => $currentPath,
        'isHome' => $isHome,
        'activePageId' => isset($page) && is_object($page) ? ($page->id ?? null) : null,
        'division' => $division,
    ];
@endphp

<header class="ce-site-header border-b border-white/10 text-white shadow-md" data-site-header>
    <div class="mx-auto w-full max-w-[1440px] px-4 lg:px-6">
        <div class="ce-site-header-main flex h-[68px] items-center gap-4 min-[1241px]:h-[76px]">
            <a href="{{ url('/') }}" class="ce-site-logo flex shrink-0 items-center gap-2.5 whitespace-nowrap leading-tight">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="h-10 w-auto min-[1241px]:h-11">
                @else
                    <span class="ce-logo-mark" aria-hidden="true">CE</span>
                    <span class="flex flex-col">
                        <span class="text-[16px] font-bold uppercase tracking-wide">{{ $companyName }}</span>
                        <span class="text-[12px] font-medium text-white/65">{{ $division->navTagline() }}</span>
                    </span>
                @endif
            </a>

            <nav class="ce-primary-nav hidden min-w-0 flex-1 justify-center min-[1241px]:flex [&_a]:whitespace-nowrap [&>ul]:flex-nowrap" aria-label="Primary">
                @include('front.partials.menu-items', array_merge($menuData, [
                    'variant' => 'header',
                ]))
            </nav>

            <div class="ms-auto flex shrink-0 items-center gap-2.5">
                <a href="{{ $ctaUrl }}" class="ce-nav-cta hidden min-[1241px]:inline-flex">
                    {{ $ctaLabel }}
                </a>

                <button type="button" class="ce-nav-burger inline-flex items-center rounded-lg border border-white/40 px-3.5 py-2 text-sm font-bold min-[1241px]:hidden" data-nav-drawer-open aria-expanded="false" aria-controls="ce-nav-drawer">
                    Menu
                </button>
            </div>
        </div>
    </div>

    <div id="ce-mega-host" class="relative">
        @include('front.partials.menu-items', array_merge($menuData, ['variant' => 'mega-host']))
    </div>

    <div id="ce-nav-drawer" class="ce-nav-drawer fixed inset-0 z-[60] hidden overflow-auto bg-[var(--ce-nav)] p-4 pb-28 text-white min-[1241px]:hidden" data-nav-drawer role="dialog" aria-modal="true" aria-label="Menu">
        <div class="mb-4 flex items-center justify-between">
            <strong class="text-lg">Menu</strong>
            <button type="button" class="rounded-lg border border-white/40 px-3 py-2 text-sm font-bold" data-nav-drawer-close>Close</button>
        </div>

        @include('front.partials.menu-items', array_merge($menuData, [
            'variant' => 'drawer',
            'videoHomeUrl' => \App\Models\Division::video()?->homeUrl(),
        ]))

        @if ($topbarNodes !== [])
            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 border-t border-white/15 pt-3 text-sm text-white/80">
                @foreach ($topbarNodes as $node)
                    @if (filled($node['url'] ?? null))
                        <a href="{{ $node['url'] }}" class="hover:text-white">{{ $node['title'] }}</a>
                    @endif
                @endforeach
            </div>
        @endif

        <div class="fixed inset-x-0 bottom-0 border-t border-white/15 bg-[var(--ce-nav)] p-3 pb-[max(12px,env(safe-area-inset-bottom))]">
            <a href="{{ $ctaUrl }}" class="ce-nav-cta block text-center">
                {{ $ctaLabel }}
            </a>
        </div>
    </div>
</header>